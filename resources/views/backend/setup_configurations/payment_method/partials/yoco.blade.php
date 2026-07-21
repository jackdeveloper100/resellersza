<form class="form-horizontal" action="{{ route('payment_method.update') }}" method="POST">
    @csrf
    <input type="hidden" name="payment_method" value="yoco">

    <div class="form-group row">
        <input type="hidden" name="types[]" value="YOCO_PUBLIC_KEY">
        <div class="col-md-4">
            <label class="col-from-label">{{ translate('Yoco Public Key') }}</label>
        </div>
        <div class="col-md-8">
            <input type="text" class="form-control" name="YOCO_PUBLIC_KEY"
                   value="{{ env('YOCO_PUBLIC_KEY') }}"
                   placeholder="{{ translate('Yoco Public Key') }}" required>
        </div>
    </div>

    <div class="form-group row">
        <input type="hidden" name="types[]" value="YOCO_SECRET_KEY">
        <div class="col-md-4">
            <label class="col-from-label">{{ translate('Yoco Secret Key') }}</label>
        </div>
        <div class="col-md-8">
            <input type="text" class="form-control" name="YOCO_SECRET_KEY"
                   value="{{ env('YOCO_SECRET_KEY') }}"
                   placeholder="{{ translate('Yoco Secret Key') }}" required>
        </div>
    </div>

    <!--<div class="form-group row">-->
    <!--    <div class="col-md-4">-->
    <!--        <label class="col-from-label">{{ translate('Yoco Mode') }}</label>-->
    <!--    </div>-->
    <!--    <div class="col-md-8">-->
    <!--        <label class="aiz-switch aiz-switch-success mb-0">-->
    <!--            <input value="1" name="yoco_sandbox" type="checkbox"-->
    <!--                   @if (get_setting('yoco_sandbox') == 1) checked @endif>-->
    <!--            <span class="slider round"></span>-->
    <!--        </label>-->
    <!--        <small class="text-muted d-block mt-1">-->
    <!--            {{ translate('Enable this to use Yoco Test Mode') }}-->
    <!--        </small>-->
    <!--    </div>-->
    <!--</div>-->

    <div class="form-group mb-0 text-right">
        <button type="submit" class="btn btn-sm btn-primary">{{ translate('Save') }}</button>
    </div>
</form>
