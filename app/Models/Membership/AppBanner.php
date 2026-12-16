<?php

namespace App\Models\Membership;

use Illuminate\Database\Eloquent\Model;

class AppBanner extends Model
{
    public const IMAGE_WIDTH = 1080;
    public const IMAGE_HEIGHT = 432;
    public const MAX_UPLOAD_KB = 4096;

    protected $table = 'membership_app_banners';
    protected $guarded = [];
}
