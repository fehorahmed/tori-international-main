@extends('layouts.app')
@section('title', 'Member App Banners')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center"><h3 class="card-title">Tori Member App Banners</h3>
        @can('ecommerce_banner_create')<button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#bannerModal">Add Banner</button>@endcan
    </div>
    <div class="card-body"><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Image</th><th>Title</th><th>Click URL</th><th>Position</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    @forelse($banners as $banner)
        <tr><td><img src="{{ asset($banner->image) }}" alt="" style="width:150px;max-height:70px;object-fit:cover"></td><td>{{ $banner->title }}</td><td>{{ $banner->url }}</td><td>{{ $banner->sort_order }}</td><td>{{ $banner->status ? 'Active' : 'Inactive' }}</td><td>
            @can('ecommerce_banner_edit')<button class="btn btn-sm btn-info" data-toggle="modal" data-target="#bannerModal" data-id="{{ $banner->id }}" data-title="{{ $banner->title }}" data-url="{{ $banner->url }}" data-sort="{{ $banner->sort_order }}" data-status="{{ $banner->status }}" data-image="{{ asset($banner->image) }}">Edit</button>@endcan
            @can('ecommerce_banner_delete')<form method="POST" action="{{ route('membership-app.banners.delete', $banner) }}" class="d-inline" onsubmit="return confirm('Delete this banner?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>@endcan
        </td></tr>
    @empty<tr><td colspan="6" class="text-center">No banners created yet.</td></tr>@endforelse
    </tbody></table></div></div>
</div>
@canany(['ecommerce_banner_create','ecommerce_banner_edit'])
<div class="modal fade" id="bannerModal" tabindex="-1"><div class="modal-dialog"><form id="bannerForm" method="POST" enctype="multipart/form-data" action="{{ route('membership-app.banners.save') }}" class="modal-content">
    @csrf<div id="methodField"></div><div class="modal-header"><h5 class="modal-title">Add App Banner</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body"><div class="form-group"><label>Title (optional)</label><input name="title" class="form-control" maxlength="255"></div>
        <div class="form-group">
            <label for="bannerImage">Banner image ({{ \App\Models\Membership\AppBanner::IMAGE_WIDTH }} × {{ \App\Models\Membership\AppBanner::IMAGE_HEIGHT }} px)</label>
            <input id="bannerImage" name="image" type="file" class="form-control" accept="image/jpeg,image/png,image/webp">
            <small class="text-muted">Maximum {{ \App\Models\Membership\AppBanner::MAX_UPLOAD_KB / 1024 }} MB.</small>
            <img id="bannerPreview" class="mt-2" style="display:none;max-width:100%">
        </div>
        <div class="form-group"><label>Click URL (optional)</label><input name="url" type="url" class="form-control" placeholder="https://example.com"></div>
        <div class="form-row"><div class="form-group col"><label>Position</label><input name="sort_order" type="number" min="0" value="0" class="form-control"></div><div class="form-group col"><label>Status</label><select name="status" class="form-control"><option value="1">Active</option><option value="0">Inactive</option></select></div></div>
    </div><div class="modal-footer"><button class="btn btn-primary">Save Banner</button></div>
</form></div></div>
@endcanany
@endsection
@section('script')
<script>
$('#bannerModal').on('show.bs.modal', function (event) {
    const button = $(event.relatedTarget), form = $('#bannerForm'), id = button.data('id');
    form[0].reset(); $('#methodField').empty(); $('#bannerPreview').hide();
    form.find('.modal-title').text(id ? 'Edit App Banner' : 'Add App Banner');
    const updateUrl = '{{ route('membership-app.banners.update', ['appBanner' => '__APP_BANNER_ID__']) }}';
    form.attr('action', id ? updateUrl.replace('__APP_BANNER_ID__', id) : '{{ route('membership-app.banners.save') }}');
    if (id) {
        $('#methodField').html('@method("PUT")'); form.find('[name=title]').val(button.data('title'));
        form.find('[name=url]').val(button.data('url')); form.find('[name=sort_order]').val(button.data('sort'));
        form.find('[name=status]').val(button.data('status')); $('#bannerPreview').attr('src', button.data('image')).show();
    }
});
</script>
@endsection
