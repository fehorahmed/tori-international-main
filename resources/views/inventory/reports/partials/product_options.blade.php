<script>
    $(function () {
        const category = $('#category');
        const product = $('#product');
        const message = $('#product-options-message');
        const initialProduct = @json(old('product', request('product')));
        const reportBranch = @json(request('report_branch_id'));
        let pending;

        function loadProducts(selectedProduct) {
            pending?.abort();
            const categoryId = category.val();
            product.empty().append(new Option(product.data('placeholder'), '')).trigger('change.select2');
            message.prop('hidden', true);

            if (!categoryId && category.prop('required')) return;

            pending = $.getJSON(@json(route('report.stock.products')), {
                category_id: categoryId,
                report_branch_id: reportBranch
            }).done(function (products) {
                products.forEach(function (item) {
                    const label = item.code ? item.name + ' — ' + item.code : item.name;
                    product.append(new Option(label, item.id));
                });
                product.val(selectedProduct || '').trigger('change.select2');
                if (!products.length) message.text('No products found for this selection.').prop('hidden', false);
            }).fail(function (xhr, status) {
                if (status !== 'abort') message.text('Could not load products. Please try again.').prop('hidden', false);
            });
        }

        category.on('change', function () {
            loadProducts(null);
        });

        if (category.val()) loadProducts(initialProduct);
    });
</script>
