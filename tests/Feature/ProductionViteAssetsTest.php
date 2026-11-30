<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Vite;
use Tests\TestCase;

class ProductionViteAssetsTest extends TestCase
{
    public function test_production_ignores_a_deployed_development_hot_file(): void
    {
        $publicPath = storage_path('framework/testing/vite-assets-'.uniqid());
        mkdir($publicPath.'/build', 0777, true);
        file_put_contents($publicPath.'/hot', 'http://127.0.0.1:5173');
        file_put_contents($publicPath.'/build/manifest.json', json_encode([
            'resources/js/app.js' => ['file' => 'assets/app-test.js', 'src' => 'resources/js/app.js', 'isEntry' => true],
        ]));
        $originalPublicPath = public_path();
        $originalEnvironment = $this->app->environment();

        try {
            $this->app->usePublicPath($publicPath);
            $this->app['env'] = 'production';
            $vite = new Vite;
            $this->app->instance(Vite::class, $vite);
            \Illuminate\Support\Facades\Vite::clearResolvedInstance(Vite::class);
            $this->assertTrue($vite->isRunningHot());

            (new AppServiceProvider($this->app))->boot();

            $tags = (string) $vite('resources/js/app.js');
            $this->assertFalse($vite->isRunningHot());
            $this->assertStringContainsString('/build/assets/app-test.js', $tags);
            $this->assertStringNotContainsString('127.0.0.1:5173', $tags);
            $this->assertStringNotContainsString('@vite/client', $tags);
        } finally {
            $this->app->usePublicPath($originalPublicPath);
            $this->app['env'] = $originalEnvironment;
            unlink($publicPath.'/hot');
            unlink($publicPath.'/build/manifest.json');
            rmdir($publicPath.'/build');
            rmdir($publicPath);
        }
    }

    public function test_local_environment_preserves_development_hot_file_configuration(): void
    {
        $this->app['env'] = 'local';
        $vite = app(Vite::class);
        $vite->useHotFile(storage_path('framework/testing/local-vite.hot'));

        (new AppServiceProvider($this->app))->boot();

        $this->assertSame(storage_path('framework/testing/local-vite.hot'), $vite->hotFile());
    }
}
