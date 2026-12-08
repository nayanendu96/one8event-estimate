var ENDPOINT = 'https://one8event.com/estimate/v2/vendors/sheet-hook';

function syncVendors() {
  var sheet = SpreadsheetApp.getActive().getSheetByName('Form responses 1');

  if (!sheet) {
    throw new Error('Form responses 1 sheet was not found.');
  }

  var token = PropertiesService.getScriptProperties().getProperty('SHEET_HOOK_TOKEN');

  if (!token) {
    throw new Error('Set script property SHEET_HOOK_TOKEN.');
  }

  var response = UrlFetchApp.fetch(ENDPOINT, {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-Sheet-Token': token },
    payload: JSON.stringify({ values: sheet.getDataRange().getDisplayValues() }),
    muteHttpExceptions: true,
  });
  var code = response.getResponseCode();

  if (code < 200 || code >= 300) {
    throw new Error('Vendor sync failed (' + code + '): ' + response.getContentText().slice(0, 300));
  }
}

function onFormSubmit() {
  syncVendors();
}

function installVendorSync() {
  ScriptApp.getProjectTriggers().forEach(function (trigger) {
    var handler = trigger.getHandlerFunction();

    if (handler === 'syncVendors' || handler === 'onFormSubmit') {
      ScriptApp.deleteTrigger(trigger);
    }
  });

  ScriptApp.newTrigger('onFormSubmit').forSpreadsheet(SpreadsheetApp.getActive()).onFormSubmit().create();
  ScriptApp.newTrigger('syncVendors').timeBased().everyHours(1).create();
}
