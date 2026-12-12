<?php

namespace Tests;

use App\Services\Plugin;
use App\Services\PluginManager;
use App\Services\Translations\JavaScript;

class JavaScriptTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->forgetInstance(JavaScript::class);
    }

    public function testGenerateReturnsTranslations()
    {
        $this->mock(PluginManager::class, function ($mock) {
            $mock->shouldReceive('getEnabledPlugins')
                ->with()
                ->once()
                ->andReturn(collect());
        });

        $translations = resolve(JavaScript::class)->generate('en');

        $this->assertIsArray($translations);
        $this->assertArrayHasKey('auth', $translations);
        $this->assertArrayHasKey('login', $translations['auth']);
    }

    public function testGenerateNeverWritesAPublicScript()
    {
        $this->mock(PluginManager::class, function ($mock) {
            $mock->shouldReceive('getEnabledPlugins')
                ->with()
                ->once()
                ->andReturn(collect());
        });

        resolve(JavaScript::class)->generate('en');

        $this->assertFileDoesNotExist(public_path('lang/en.js'));
    }

    public function testGenerateIncludesEnabledPluginTranslations()
    {
        $directory = sys_get_temp_dir().'/bs-plugin-lang-'.uniqid();
        mkdir($directory.'/en', 0777, true);
        file_put_contents($directory.'/en/front-end.yml', "hello: Hello\n");
        $this->app['translator']->addNamespace('fakeplugin', $directory);

        $this->mock(PluginManager::class, function ($mock) {
            $mock->shouldReceive('getEnabledPlugins')
                ->with()
                ->once()
                ->andReturn(collect([
                    new Plugin('/reina', ['name' => 'fakeplugin', 'namespace' => 'fakeplugin']),
                ]));
        });

        $translations = resolve(JavaScript::class)->generate('en');

        $this->assertSame(['hello' => 'Hello'], $translations['fakeplugin']);
    }

    public function testFallbackLocale()
    {
        $this->get('/', ['Accept-Language' => 'xyz'])
            ->assertSuccessful()
            ->assertSee('id="blessing-i18n"', false);
    }
}
