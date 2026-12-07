<?php

use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SmsResponseCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Run db:seed the same way deploy.sh does on the server.
 */
function seedLikeDeploy(): void
{
    app()['env'] = 'production';

    test()->artisan('db:seed', ['--force' => true])->assertSuccessful();
}

it('seeds the admin, products, site content and SMS codes on the first deploy', function () {
    seedLikeDeploy();

    $admin = User::query()->sole();

    expect($admin->email)->toBe('admin@nextfusion.com')
        ->and(Hash::check('password', $admin->password))->toBeTrue()
        ->and(Product::query()->count())->toBeGreaterThan(0)
        ->and(Post::query()->count())->toBeGreaterThan(0)
        ->and(Setting::query()->where('key', 'site_name')->exists())->toBeTrue()
        ->and(SmsResponseCode::query()->count())->toBeGreaterThan(0);
});

it('never resets the admin email or password on later deploys', function () {
    seedLikeDeploy();

    User::query()->sole()->update([
        'email' => 'owner@example.com',
        'password' => Hash::make('new-secret'),
    ]);

    seedLikeDeploy();

    $admin = User::query()->sole();

    expect($admin->email)->toBe('owner@example.com')
        ->and(Hash::check('new-secret', $admin->password))->toBeTrue();
});

it('keeps products and posts edited or deleted in the admin panel on later deploys', function () {
    seedLikeDeploy();

    $editedProduct = Product::query()->orderBy('id')->first();
    $editedProduct->update(['demo_url' => 'https://demo.example.com']);
    $featureCount = $editedProduct->features()->count();
    $deletedProduct = Product::query()->orderByDesc('id')->first();
    $deletedProduct->delete();
    $productCount = Product::query()->count();

    $editedPost = Post::query()->first();
    $editedPost->update(['title' => ['en' => 'Edited title', 'bn' => 'Edited title']]);

    seedLikeDeploy();

    expect(Product::query()->count())->toBe($productCount)
        ->and(Product::query()->whereKey($deletedProduct->id)->exists())->toBeFalse()
        ->and($editedProduct->fresh()->demo_url)->toBe('https://demo.example.com')
        ->and($editedProduct->features()->count())->toBe($featureCount)
        ->and($editedPost->fresh()->title)->toBe(['en' => 'Edited title', 'bn' => 'Edited title']);
});

it('keeps edited settings and SMS codes but adds missing ones on later deploys', function () {
    seedLikeDeploy();

    Setting::query()->where('key', 'contact_email')->update(['value' => json_encode('hello@example.com')]);
    Setting::query()->where('key', 'site_name')->delete();

    $editedCode = SmsResponseCode::query()->where('code', '1007')->sole();
    $editedCode->update(['message' => 'Recharge the BulkSMSBD balance']);
    $deletedCode = SmsResponseCode::query()->where('code', '1001')->sole();
    $deletedCode->delete();

    seedLikeDeploy();

    expect(Setting::query()->where('key', 'contact_email')->value('value'))->toBe('hello@example.com')
        ->and(Setting::query()->where('key', 'site_name')->value('value'))->toBe('NextFusion')
        ->and($editedCode->fresh()->message)->toBe('Recharge the BulkSMSBD balance')
        ->and(SmsResponseCode::query()->where('code', '1001')->exists())->toBeTrue();
});
