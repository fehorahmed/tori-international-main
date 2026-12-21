@extends('layouts.app')
@section('title','Product Images')

@section('style')
<style>
    .hidden {
        display: none !important;
    }
    .block__list img {
        /* height: 100px; */
    }
    .block__list_tags li {
        display: inline-block;
        text-align: center;
    }
    .block__list li {
        width: 9.8%;
        list-style: none;
        cursor: move;
    }
    .img-thumbnail {
        background-color: #fff !important;
    }
    .img-thumbnail {
        padding: 4px;
        line-height: 1.42857143;
        background-color: #fff;
        border: 1px solid #ddd;
        border-radius: 4px;
        -webkit-transition: all .2s ease-in-out;
        -o-transition: all .2s ease-in-out;
        transition: all .2s ease-in-out;
        display: inline-block;
        max-width: 100%;
        height: auto;
    }
    .btnRemoveImage {
        color: red !important;
        cursor: pointer !important;
    }
</style>
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header with-border">
                    <h3 class="card-title">Product Information</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <form id="product-images-form" class="form-horizontal" method="POST" enctype="multipart/form-data" action="{{ route('ecom_product.images', ['product' => $product->id]) }}">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Product Name</th>
                                    <td>{{ $product->name }}</td>
                                    <th>Product Code</th>
                                    <td>{{ $product->code }}</td>
                                </tr>
                                <tr>
                                    <th>Brand</th>
                                    <td>{{ $product->brand->name??'' }}</td>
                                    <th>Category</th>
                                    <td>{{ $product->category->name??'' }}</td>
                                </tr>
                            </table>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-info" id="btnUploadImages">Upload Images</button>
                                <input type="file" class="hidden" accept="image/jpeg,image/png,image/webp,image/avif" multiple id="inputImages">
                                <input type="hidden" id="product_id" value="{{ $product->id }}">
                                <div id="upload-status" class="mt-2" role="status"></div>
                                <ul id="upload-errors" class="text-danger mb-0" role="alert"></ul>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-md-12">
                                <div style="width: 100%;height: auto;border: 3px dotted {{ $errors->has('imagesId') ? 'red' :'black' }};padding: 20px;">
                                    <div class="row" id="images" style="padding: 20px;">
                                        <span>Drag & Drop Images from your computer</span>
                                        <ul id="image-container" class="block__list block__list_tags">
                                            @if (old('imagesId') != null && sizeof(old('imagesId')) > 0)
                                                @foreach(old('imagesId') as $img)
                                                    <li>
                                                        <div class="image-item" style="margin-right: 10px">
                                                            <img class="img-thumbnail img" style="margin-bottom: 10px"
                                                                 src="{{ asset(old('imagesSrc.'.$loop->index)) }}">
                                                            <a class="btnRemoveImage">Remove</a>

                                                            <input class="inputImageId" type="hidden" name="imagesId[]" value="{{ $img }}">
                                                            <input class="inputImageSrc" type="hidden" name="imagesSrc[]" value="{{ old('imagesSrc.'.$loop->index) }}">
                                                        </div>
                                                    </li>
                                                @endforeach
                                            @else
                                                @if (sizeof($product->images) > 0)
                                                    @foreach($product->images as $img)
                                                        <li class="img-item">
                                                            <div class="image-item">
                                                                <img class="img-thumbnail img" style="margin-bottom: 10px"
                                                                     src="{{ asset($img->path) }}">
                                                                <a class="btnRemoveImage">Remove</a>

                                                                <input class="inputImageId" type="hidden" name="imagesId[]" value="{{ $img->id }}">
                                                                <input class="inputImageSrc" type="hidden" name="imagesSrc[]" value="{{ $img->path }}">
                                                            </div>
                                                        </li>
                                                    @endforeach
                                                @endif
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @error('imagesId')
                        <span class="help-block text-red">{{ $message }}</span>
                        @enderror
                    </div>
                    <!-- /.card-body -->

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary bg-gradient-primary">Save</button>
                        <a href="{{ route('ecom_product') }}" class="btn btn-danger bg-gradient-danger float-right">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <template id="imageTemplate">
        <li>
            <div class="image-item" style="margin-right: 10px">
                <img class="img-thumbnail img" style="margin-bottom: 10px">
                <a class="btnRemoveImage">Remove</a>

                <input class="inputImageId" type="hidden" name="imagesId[]">
                <input class="inputImageSrc" type="hidden" name="imagesSrc[]">
            </div>
        </li>
    </template>
@endsection
@section('script')
    <script>
        (() => {
            const form = document.getElementById('product-images-form');
            const input = document.getElementById('inputImages');
            const uploadButton = document.getElementById('btnUploadImages');
            const saveButton = form.querySelector('button[type="submit"]');
            const dropZone = document.getElementById('images');
            const imageList = document.getElementById('image-container');
            const template = document.getElementById('imageTemplate');
            const status = document.getElementById('upload-status');
            const errors = document.getElementById('upload-errors');
            const uploadUrl = @json(route('ecom_product.upload_images'));
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
            const maxFileSize = 1200 * 1024;
            let uploading = false;

            uploadButton.addEventListener('click', () => input.click());
            input.addEventListener('change', () => {
                uploadFiles([...input.files]);
                input.value = '';
            });

            dropZone.addEventListener('dragover', (event) => {
                if (event.dataTransfer.types.includes('Files')) event.preventDefault();
            });
            dropZone.addEventListener('drop', (event) => {
                if (!event.dataTransfer.files.length) return;
                event.preventDefault();
                uploadFiles([...event.dataTransfer.files]);
            });

            imageList.addEventListener('click', (event) => {
                const removeButton = event.target.closest('.btnRemoveImage');
                if (removeButton) removeButton.closest('li').remove();
            });
            form.addEventListener('submit', (event) => {
                if (uploading) event.preventDefault();
            });

            async function uploadFiles(files) {
                if (uploading || !files.length) return;

                uploading = true;
                uploadButton.disabled = true;
                saveButton.disabled = true;
                errors.replaceChildren();
                let uploaded = 0;

                try {
                    for (const file of files) {
                        status.textContent = 'Uploading images…';
                        try {
                            if (imageList.children.length >= 20) throw new Error('A maximum of 20 images is allowed.');
                            if (file.size > maxFileSize) throw new Error('The image must be 1.2 MB or smaller.');
                            if (file.type && !allowedTypes.includes(file.type)) {
                                throw new Error('Choose a JPG, PNG, WebP, or AVIF image.');
                            }

                            const body = new FormData();
                            body.append('_token', form.elements._token.value);
                            body.append('product_id', document.getElementById('product_id').value);
                            body.append('file', file);

                            const response = await fetch(uploadUrl, { method: 'POST', headers: { Accept: 'application/json' }, body });
                            const result = await response.json().catch(() => ({}));
                            if (!response.ok || !result.success) {
                                const message = result.errors?.file?.[0] || result.message || 'Upload failed. Please try again.';
                                throw new Error(message);
                            }

                            const item = template.content.cloneNode(true);
                            item.querySelector('.img').src = result.data.fullPath;
                            item.querySelector('.inputImageId').value = result.data.id;
                            item.querySelector('.inputImageSrc').value = result.data.path;
                            imageList.append(item);
                            uploaded++;
                        } catch (error) {
                            const item = document.createElement('li');
                            item.textContent = file.name + ': ' + error.message;
                            errors.append(item);
                        }
                    }
                } finally {
                    status.textContent = uploaded ? uploaded + ' image(s) uploaded. Click Save to finish.' : '';
                    uploadButton.disabled = false;
                    saveButton.disabled = false;
                    uploading = false;
                }
            }

            if (window.jQuery?.fn.sortable) {
                window.jQuery(imageList).sortable({ items: '> li', cancel: '.btnRemoveImage' });
            }
        })();
    </script>
@endsection
