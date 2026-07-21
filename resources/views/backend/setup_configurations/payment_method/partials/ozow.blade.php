<div class="form-group row">
    <label class="col-lg-3 col-from-label">Ozow Site Code</label>
    <div class="col-lg-9">
        <input type="hidden" name="types[][key]" value="OZOW_SITE_CODE">
        <input type="text" class="form-control" name="OZOW_SITE_CODE" value="{{ env('OZOW_SITE_CODE') }}">
    </div>
</div>
<div class="form-group row">
    <label class="col-lg-3 col-from-label">Ozow API Key</label>
    <div class="col-lg-9">
        <input type="hidden" name="types[][key]" value="OZOW_API_KEY">
        <input type="text" class="form-control" name="OZOW_API_KEY" value="{{ env('OZOW_API_KEY') }}">
    </div>
</div>
<div class="form-group row">
    <label class="col-lg-3 col-from-label">Ozow Private Key</label>
    <div class="col-lg-9">
        <input type="hidden" name="types[][key]" value="OZOW_PRIVATE_KEY">
        <input type="text" class="form-control" name="OZOW_PRIVATE_KEY" value="{{ env('OZOW_PRIVATE_KEY') }}">
    </div>
</div>
<div class="form-group row">
    <label class="col-lg-3 col-from-label">Ozow Base URL</label>
    <div class="col-lg-9">
        <input type="hidden" name="types[][key]" value="OZOW_BASE_URL">
        <input type="text" class="form-control" name="OZOW_BASE_URL" value="{{ env('OZOW_BASE_URL') }}">
    </div>
</div>
