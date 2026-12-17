<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class YandexMapsTest extends TestCase
{
    public function test_resources_use_neither_js_api_2_nor_a_hardcoded_key(): void
    {
        $offences = [];
        foreach (File::allFiles(resource_path()) as $file) {
            $text = file_get_contents($file->getPathname());
            if (preg_match('~api-maps\.yandex\.ru/2\.1|@pbe/react-yandex-maps~', $text)) {
                $offences[] = $file->getRelativePathname().' uses JS API 2.1';
            }
            if (preg_match('~apikey=[0-9a-f]{8}-[0-9a-f]{4}~i', $text)) {
                $offences[] = $file->getRelativePathname().' hardcodes a key';
            }
        }
        $this->assertSame([], $offences);
    }
}
