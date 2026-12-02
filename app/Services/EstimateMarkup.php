<?php

namespace App\Services;

class EstimateMarkup
{
    public static function renderCategorySelect(array $categories, $selectedId = ''): string
    {
        $html = '<select class="categorySelect">';
        $html .= '<option value="">Select Category</option>';

        foreach ($categories as $category) {
            $id = (int) $category['id'];
            $name = htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8');
            $selected = ((string) $selectedId === (string) $id) ? ' selected' : '';
            $html .= '<option value="'.$id.'"'.$selected.'>'.$name.'</option>';
        }

        $html .= '</select>';

        return $html;
    }

    public static function renderItemRow(bool $isManager = false): string
    {
        $rateCells = $isManager
            ? '<td class="manager-hidden">&nbsp;</td>
                    <td class="manager-hidden">&nbsp;</td>
                    <td class="manager-hidden">&nbsp;</td>'
            : '<td class="manager-hidden">
                        <div class="inpBx">
                            <input type="text" placeholder="Rate" class="txtfld itemRateInput"/>
                        </div>
                    </td>
                    <td class="manager-hidden">
                        <div class="inpBx">
                            <input type="text" placeholder="Amt" class="txtfld itemAmtInput" readonly/>
                        </div>
                    </td>
                    <td class="manager-hidden">&nbsp;</td>';

        return '
                <tr class="item-row">
                    <td>
                        <div class="itemRowLead">
                            <span class="itemDragHandle no-print" draggable="true" title="Drag to reorder row" aria-label="Drag to reorder row"></span>
                            <div class="inpBx itemNameWrap">
                                <textarea rows="1" placeholder="" class="txtfld itemNameInput" autocomplete="off"></textarea>
                                <div class="itemSuggestList"></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <textarea rows="1" placeholder="" class="txtfld itemDescriptionInput"></textarea>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="" class="txtfld"/>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="" class="txtfld itemSqftInput"/>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="" class="txtfld itemQtyInput"/>
                        </div>
                    </td>
                    '.$rateCells.'
                    <td class="no-print"><span class="closeBtn" title="Delete Row">Close</span></td>
                </tr>';
    }

    public static function renderEstimateGroup(array $categories, bool $isManager = false): string
    {
        return '
            <tbody class="estimate-group">
                <tr>
                    <th colspan="7">
                        <div class="secHdrT1"><span class="groupDragHandle no-print" draggable="true" title="Drag to reorder group" aria-label="Drag to reorder group"></span><label class="vendorGroupSelect no-print" title="Include this category in vendor requirement"><input type="checkbox" class="vendorGroupCheckbox"><span class="vendorGroupSelectLabel">Vendor</span></label>'.self::renderCategorySelect($categories).'</div>
                    </th>
                    <th class="manager-hidden"><div class="secHdrT2"><span class="tclr02 group-subtotal">0</span></div></th>
                    <th class="no-print"><span class="closeBtnGroup" title="Delete Group">Close</span></th>
                </tr>'.self::renderItemRow($isManager).'
                <tr class="add-row-tr no-print">
                    <td colspan="9">
                        <div class="adRowBtnBx">
                            <span class="addRowBtn">Add Row</span>
                        </div>
                    </td>
                </tr>
            </tbody>';
    }

    public static function renderVendorItemRow(): string
    {
        return '
                <tr class="item-row">
                    <td>
                        <div class="itemRowLead">
                            <span class="itemDragHandle no-print" draggable="true" title="Drag to reorder row" aria-label="Drag to reorder row"></span>
                            <div class="inpBx itemNameWrap">
                                <textarea rows="1" placeholder="" class="txtfld itemNameInput" autocomplete="off"></textarea>
                                <div class="itemSuggestList"></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <textarea rows="1" placeholder="" class="txtfld itemDescriptionInput"></textarea>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="" class="txtfld"/>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="" class="txtfld itemSqftInput"/>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="" class="txtfld itemQtyInput"/>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="Rate" class="txtfld itemRateInput"/>
                        </div>
                    </td>
                    <td>
                        <div class="inpBx">
                            <input type="text" placeholder="Amt" class="txtfld itemAmtInput" readonly/>
                        </div>
                    </td>
                    <td>&nbsp;</td>
                    <td class="no-print"><span class="closeBtn" title="Delete Row">Close</span></td>
                </tr>';
    }

    public static function renderVendorGroup(array $categories): string
    {
        return '
            <tbody class="estimate-group">
                <tr>
                    <th colspan="7">
                        <div class="secHdrT1"><span class="groupDragHandle no-print" draggable="true" title="Drag to reorder group" aria-label="Drag to reorder group"></span>'.self::renderCategorySelect($categories).'</div>
                    </th>
                    <th><div class="secHdrT2"><span class="tclr02 group-subtotal">0</span></div></th>
                    <th class="no-print"><span class="closeBtnGroup" title="Delete Group">Close</span></th>
                </tr>'.self::renderVendorItemRow().'
                <tr class="add-row-tr no-print">
                    <td colspan="9">
                        <div class="adRowBtnBx">
                            <span class="addRowBtn">Add Row</span>
                        </div>
                    </td>
                </tr>
            </tbody>';
    }
}
