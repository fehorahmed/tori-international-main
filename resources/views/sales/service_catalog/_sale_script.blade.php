<script>
    function saleServiceRows() {
        return $('#sale-service-lines .sale-service-line').toArray().map(function (element) {
            const row = $(element);
            const quantity = Number(row.find('.sale-service-quantity').val()) || 0;
            const price = Number(row.find('.sale-service-price').val()) || 0;
            const total = Math.round((quantity * price + Number.EPSILON) * 100) / 100;
            row.find('.sale-service-total').text(total.toFixed(2));

            return {name: row.find('.sale-service-select option:selected').text().trim(), quantity, price, total};
        });
    }

    $(function () {
        let nextIndex = $('#sale-service-lines .sale-service-line').length;
        $('#add-sale-service').on('click', function () {
            const template = document.getElementById('sale-service-template').innerHTML;
            $('#sale-service-lines').append(template.replaceAll('__INDEX__', nextIndex++));
            $('#sale-service-lines .sale-service-line:last select').trigger('focus');
            calculate();
        });
        $('#sale-service-lines').on('click', '.remove-sale-service', function () {
            $(this).closest('.sale-service-line').remove();
            calculate();
        }).on('input change', 'input, select', calculate);
    });
</script>
