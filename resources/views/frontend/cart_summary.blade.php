<table class="table-cart table-bordered">
    <tbody>
        <tr>
            <td><strong>{{ translate('Subtotal') }}</strong></td>
            <td class="text-right">{{ format_price($subtotal ?? 0) }}</td>
        </tr>

        <tr>
            <td><strong>{{ get_setting('admin_fee_label') ?? 'Admin Fee' }}</strong></td>
            <td class="text-right">{{ single_price(get_setting('admin_fee_amount') ?? 100) }}</td>
        </tr>

        <tr>
            <td><strong>{{ translate('Shipping') }}</strong></td>
            <td class="text-right">{{ format_price($shipping ?? 0) }}</td>
        </tr>

        <tr>
            <td><strong>{{ translate('Tax') }}</strong></td>
            <td class="text-right">{{ format_price($tax ?? 0) }}</td>
        </tr>

        <tr>
            <td><strong>{{ translate('Total') }}</strong></td>
            <td class="text-right">{{ format_price($total ?? 0) }}</td>
        </tr>
    </tbody>
</table>
