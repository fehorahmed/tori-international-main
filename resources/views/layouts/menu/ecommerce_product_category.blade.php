@if(auth()->user()->can('ecommerce') && auth()->user()->can('product_category') && auth()->user()->hasHeadOfficeAccess())
    <li class="nav-item">
        <a href="{{ route('ecom_product_categories.index') }}"
           class="nav-link {{ request()->routeIs('ecom_product_categories.*') ? 'active' : '' }}"
           data-search-aliases="Ecommerce Product Category|Ecommerce Product Categories">
            <i class="nav-icon fas fa-tags"></i>
            <p>Product Category</p>
        </a>
    </li>
@endif
