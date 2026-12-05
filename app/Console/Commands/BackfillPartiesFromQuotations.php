<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Turns free-text organisation names on existing quotations into real parties.
 *
 * A quotation is "linked" to a party when its company_name equals the party's
 * business_name (case/space-insensitive) - that is exactly what the organisation
 * chooser writes and what the party page matches on. So the backfill:
 *   1. groups quotations by normalised organisation name,
 *   2. reuses an existing party (matched by business name, then short name) or creates one,
 *   3. rewrites quotations whose spelling differs so they carry the party's exact name,
 *   4. adds the project owner / phone typed on those quotations to the party's contact people
 *      (what the quotation "Contact person" picker lists).
 *
 * Safe to re-run: once names match, nothing is left to do.
 */
class BackfillPartiesFromQuotations extends Command
{
    protected $signature = 'parties:backfill
        {--dry-run : Show what would happen without changing anything}
        {--restore= : Undo a previous run using its backup file}
        {--drop-created-parties : With --restore, also delete the parties that run created}';

    protected $description = 'Create parties (and their contact people) from names typed on old quotations and link the quotations to them';

    /** @var array<string, int> normalised key => party id */
    private array $partyByName = [];

    /** @var array<string, int> normalised key => party id */
    private array $partyByShortname = [];

    /** @var array<string, true> lowercase short names already taken */
    private array $takenShortnames = [];

    public function handle(): int
    {
        if ($this->option('restore')) {
            return $this->restore((string) $this->option('restore'));
        }

        if (!Schema::hasTable('parties') || !Schema::hasTable('estimates')) {
            $this->info('Nothing to do: parties or estimates table does not exist yet.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');

        $this->loadParties();
        $groups = $this->groupQuotations();

        if ($groups === []) {
            $this->info('No quotations with an organisation name found.');

            return self::SUCCESS;
        }

        $plan = [];
        $created = 0;
        $reused = 0;
        $relinked = 0;

        foreach ($groups as $key => $group) {
            $partyId = $this->partyByName[$key] ?? $this->partyByShortname[$key] ?? null;
            $party = $partyId ? DB::table('parties')->where('id', $partyId)->first(['id', 'business_name']) : null;
            $action = 'reuse';

            if ($party) {
                $canonical = (string) $party->business_name;
                $reused++;
            } else {
                $canonical = $this->canonicalName($group['spellings']);
                $action = 'create';
                $created++;
            }

            $toRewrite = array_values(array_filter(
                $group['rows'],
                fn (array $row) => $row['name'] !== $canonical
            ));
            $relinked += count($toRewrite);

            // Several spellings can resolve to one existing party (by name and by short name).
            $planKey = $party ? 'party:'.$party->id : $key;

            if (isset($plan[$planKey])) {
                $plan[$planKey]['count'] += count($group['rows']);
                $plan[$planKey]['rewrite'] = array_merge($plan[$planKey]['rewrite'], $toRewrite);
                $plan[$planKey]['contacts'] += $group['contacts'];
                continue;
            }

            $plan[$planKey] = [
                'action' => $action,
                'canonical' => $canonical,
                'party' => $party,
                'address' => $group['address'],
                'count' => count($group['rows']),
                'rewrite' => $toRewrite,
                'contacts' => $group['contacts'],
            ];
        }

        // Contact people (project owner + phone typed on quotations) that the party does not have yet.
        foreach ($plan as $planKey => $item) {
            $plan[$planKey]['newContacts'] = $this->missingContacts($item['party']?->id, $item['contacts']);
        }

        // $reused counted per group above; recount per distinct party for the summary.
        $reused = count(array_filter($plan, fn (array $item) => $item['action'] === 'reuse'));

        $this->table(
            ['Organisation', 'Party', 'Quotations', 'Names to fix', 'Contacts to add'],
            array_map(fn (array $item) => [
                mb_strimwidth($item['canonical'], 0, 48, '...'),
                $item['action'] === 'create' ? 'will be created' : 'existing',
                $item['count'],
                count($item['rewrite']),
                count($item['newContacts']),
            ], array_values($plan))
        );

        $contactTotal = array_sum(array_map(fn (array $item) => count($item['newContacts']), $plan));

        $this->reportLooseDuplicates($plan);

        $this->line(sprintf(
            '%d organisation(s): %d new party(ies), %d existing; %d quotation name(s) to normalise; %d contact person(s) to add.',
            count($plan),
            $created,
            $reused,
            $relinked,
            $contactTotal
        ));

        if ($dryRun) {
            $this->warn('Dry run - nothing was changed.');

            return self::SUCCESS;
        }

        if ($created === 0 && $relinked === 0 && $contactTotal === 0) {
            $this->info('Everything is already linked.');

            return self::SUCCESS;
        }

        $backup = [
            'created_at' => now()->toIso8601String(),
            'parties' => [],
            'estimates' => [],
            'plannings' => [],
            'contacts' => [],
            'contact_phones' => [],
        ];

        DB::transaction(function () use ($plan, &$backup) {
            foreach ($plan as $item) {
                if ($item['action'] === 'create') {
                    $partyId = DB::table('parties')->insertGetId([
                        'business_name' => $item['canonical'],
                        'business_shortname' => $this->uniqueShortname($item['canonical']),
                        'current_address' => $item['address'] !== '' ? $item['address'] : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $backup['parties'][] = $partyId;
                } else {
                    $partyId = (int) $item['party']->id;
                }

                foreach ($item['rewrite'] as $row) {
                    $this->rewriteQuotation($row['id'], $item['canonical'], $backup);
                }

                $this->applyContacts($partyId, $item['contacts'], $backup);
            }
        });

        $path = $this->writeBackup($backup);

        $this->info(sprintf('Done. Backup of changed rows: %s', $path));

        return self::SUCCESS;
    }

    /**
     * What it takes to make the party's contact list include the (owner, phone) pairs seen on its quotations.
     * A person already on the party (same name, compatible phone) is reused; a missing phone is filled in.
     *
     * @param  array<string, array{name: string, phone: string}>  $pairs
     * @return array<int, array<string, mixed>>
     */
    private function planContacts(?int $partyId, array $pairs): array
    {
        $existing = $partyId
            ? DB::table('party_contacts')->where('party_id', $partyId)->orderBy('id')->get(['id', 'name', 'phone'])->all()
            : [];

        $namesWithPhone = [];

        foreach ($pairs as $pair) {
            if ($pair['phone'] !== '') {
                $namesWithPhone[mb_strtolower($pair['name'])] = true;
            }
        }

        $actions = [];

        foreach ($pairs as $pair) {
            $nameKey = mb_strtolower($pair['name']);

            // "Asha" with no phone is redundant when "Asha, 98xxxx" is also on a quotation.
            if ($pair['phone'] === '' && isset($namesWithPhone[$nameKey])) {
                continue;
            }

            $match = null;

            foreach ($existing as $contact) {
                if (mb_strtolower(trim((string) $contact->name)) !== $nameKey) {
                    continue;
                }

                if ($pair['phone'] === ''
                    || trim((string) $contact->phone) === ''
                    || preg_replace('/\D+/', '', (string) $contact->phone) === preg_replace('/\D+/', '', $pair['phone'])) {
                    $match = $contact;
                    break;
                }
            }

            if ($match) {
                if ($pair['phone'] !== '' && trim((string) $match->phone) === '') {
                    $actions[] = ['type' => 'fill', 'id' => $match->id, 'phone' => $pair['phone'], 'old' => $match->phone];
                    $match->phone = $pair['phone'];
                }

                continue;
            }

            $actions[] = ['type' => 'create', 'name' => $pair['name'], 'phone' => $pair['phone']];
            $existing[] = (object) ['id' => null, 'name' => $pair['name'], 'phone' => $pair['phone']];
        }

        return $actions;
    }

    /** @return array<int, array<string, mixed>> */
    private function missingContacts(?int $partyId, array $pairs): array
    {
        return $this->planContacts($partyId, $pairs);
    }

    private function applyContacts(int $partyId, array $pairs, array &$backup): void
    {
        $actions = $this->planContacts($partyId, $pairs);

        if ($actions === []) {
            return;
        }

        $sort = (int) DB::table('party_contacts')->where('party_id', $partyId)->max('sort_order');

        foreach ($actions as $action) {
            if ($action['type'] === 'create') {
                $backup['contacts'][] = DB::table('party_contacts')->insertGetId([
                    'party_id' => $partyId,
                    'name' => $action['name'],
                    'phone' => $action['phone'] !== '' ? $action['phone'] : null,
                    'sort_order' => ++$sort,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                continue;
            }

            $backup['contact_phones'][$action['id']] = $action['old'];
            DB::table('party_contacts')->where('id', $action['id'])->update(['phone' => $action['phone'], 'updated_at' => now()]);
        }
    }

    private function loadParties(): void
    {
        foreach (DB::table('parties')->get(['id', 'business_name', 'business_shortname']) as $party) {
            $this->partyByName[$this->key($party->business_name)] ??= (int) $party->id;
            $this->partyByShortname[$this->key($party->business_shortname)] ??= (int) $party->id;
            $this->takenShortnames[mb_strtolower((string) $party->business_shortname)] = true;
        }
    }

    /**
     * @return array<string, array{spellings: array<string, int>, rows: array<int, array{id: string, name: string}>, address: string, address_at: string}>
     */
    private function groupQuotations(): array
    {
        $groups = [];

        $rows = DB::table('estimates')
            ->where('is_deleted', 0)
            ->whereRaw("TRIM(COALESCE(company_name, '')) <> ''")
            ->orderBy('updated_at')
            ->select(['id', 'company_name', 'list_phone', 'data', 'updated_at'])
            ->cursor();

        foreach ($rows as $row) {
            $name = (string) $row->company_name;
            $key = $this->key($name);

            if ($key === '') {
                continue;
            }

            $groups[$key] ??= ['spellings' => [], 'rows' => [], 'address' => '', 'address_at' => '', 'contacts' => []];
            $display = $this->collapse($name);
            $groups[$key]['spellings'][$display] = ($groups[$key]['spellings'][$display] ?? 0) + 1;
            $groups[$key]['rows'][] = ['id' => (string) $row->id, 'name' => $name];

            // Rows arrive oldest first, so the last non-empty address wins (most recent).
            $address = $this->headerValue((string) $row->data, 'organisationAddress');

            if ($address !== '') {
                $groups[$key]['address'] = mb_substr($address, 0, 1000);
            }

            // Project owner + phone typed on the quotation = a contact person of this party.
            $owner = mb_substr($this->collapse($this->headerValue((string) $row->data, 'projectOwner')), 0, 255);
            $phone = mb_substr($this->collapse((string) $row->list_phone), 0, 32);

            if ($owner !== '') {
                $groups[$key]['contacts'][mb_strtolower($owner).'|'.preg_replace('/\D+/', '', $phone)] = ['name' => $owner, 'phone' => $phone];
            }
        }

        ksort($groups);

        return $groups;
    }

    /**
     * Most used spelling wins; ties go to the one that sorts first (stable).
     *
     * @param  array<string, int>  $spellings
     */
    private function canonicalName(array $spellings): string
    {
        uksort($spellings, fn ($a, $b) => ($spellings[$b] <=> $spellings[$a]) ?: strcmp($a, $b));

        return mb_substr((string) array_key_first($spellings), 0, 255);
    }

    private function rewriteQuotation(string $id, string $canonical, array &$backup): void
    {
        $row = DB::table('estimates')->where('id', $id)->first(['company_name', 'data']);

        if (!$row) {
            return;
        }

        $backup['estimates'][$id] = ['company_name' => $row->company_name, 'data' => $row->data];

        $data = $row->data;
        $decoded = json_decode((string) $data, true);

        if (is_array($decoded) && isset($decoded['header']) && is_array($decoded['header'])) {
            $decoded['header']['companyName'] = $canonical;
            $data = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        }

        // updated_at = updated_at keeps the quotation's "last edited" time and any open editor's version stamp.
        DB::update(
            'UPDATE estimates SET company_name = ?, data = ?, updated_at = updated_at WHERE id = ?',
            [$canonical, $data, $id]
        );

        if (Schema::hasTable('plannings')) {
            $plans = DB::table('plannings')->where('estimate_id', $id)->get(['id', 'company_name']);

            foreach ($plans as $plan) {
                $backup['plannings'][$plan->id] = $plan->company_name;
            }

            DB::update('UPDATE plannings SET company_name = ?, updated_at = updated_at WHERE estimate_id = ?', [$canonical, $id]);
        }
    }

    /**
     * Names that differ only by punctuation or "and"/"&" are probably the same organisation.
     * They are never merged automatically, only listed so someone can tidy them up.
     */
    private function reportLooseDuplicates(array $plan): void
    {
        $loose = [];

        foreach ($plan as $item) {
            $simple = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(str_replace('&', 'and', $item['canonical'])));
            $loose[$simple][] = $item['canonical'];
        }

        $loose = array_filter($loose, fn (array $names) => count($names) > 1);

        if ($loose === []) {
            return;
        }

        $this->warn('These look like the same organisation spelled differently (left as separate parties):');

        foreach ($loose as $names) {
            $this->line('  - '.implode('  |  ', $names));
        }
    }

    private function uniqueShortname(string $name): string
    {
        $base = mb_substr($this->collapse($name), 0, 64);
        $candidate = $base;
        $n = 2;

        while (isset($this->takenShortnames[mb_strtolower($candidate)])) {
            $suffix = ' '.$n++;
            $candidate = mb_substr($base, 0, 64 - mb_strlen($suffix)).$suffix;
        }

        $this->takenShortnames[mb_strtolower($candidate)] = true;

        return $candidate;
    }

    private function headerValue(string $json, string $field): string
    {
        $decoded = json_decode($json, true);

        if (!is_array($decoded) || !is_array($decoded['header'] ?? null)) {
            return '';
        }

        return trim((string) ($decoded['header'][$field] ?? ''));
    }

    private function collapse(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    private function key(?string $value): string
    {
        return mb_strtolower($this->collapse((string) $value));
    }

    private function writeBackup(array $backup): string
    {
        $dir = storage_path('app/party-backfill');
        File::ensureDirectoryExists($dir);

        $path = $dir.DIRECTORY_SEPARATOR.'backfill-'.now()->format('Ymd-His').'.json';
        File::put($path, json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        return $path;
    }

    private function restore(string $path): int
    {
        if (!is_file($path)) {
            $this->error('Backup file not found: '.$path);

            return self::FAILURE;
        }

        $backup = json_decode((string) file_get_contents($path), true);

        if (!is_array($backup)) {
            $this->error('Backup file is not valid JSON.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($backup) {
            foreach ($backup['estimates'] ?? [] as $id => $old) {
                DB::update(
                    'UPDATE estimates SET company_name = ?, data = ?, updated_at = updated_at WHERE id = ?',
                    [$old['company_name'], $old['data'], $id]
                );
            }

            foreach ($backup['plannings'] ?? [] as $planId => $oldName) {
                DB::update('UPDATE plannings SET company_name = ?, updated_at = updated_at WHERE id = ?', [$oldName, $planId]);
            }

            if (($backup['contacts'] ?? []) !== []) {
                DB::table('party_contacts')->whereIn('id', $backup['contacts'])->delete();
            }

            foreach ($backup['contact_phones'] ?? [] as $contactId => $oldPhone) {
                DB::table('party_contacts')->where('id', $contactId)->update(['phone' => $oldPhone]);
            }

            if ($this->option('drop-created-parties') && ($backup['parties'] ?? []) !== []) {
                DB::table('parties')->whereIn('id', $backup['parties'])->delete();
            }
        });

        $this->info(sprintf(
            'Restored %d quotation(s)%s.',
            count($backup['estimates'] ?? []),
            $this->option('drop-created-parties') ? ' and removed '.count($backup['parties'] ?? []).' created party(ies)' : ''
        ));

        return self::SUCCESS;
    }
}
