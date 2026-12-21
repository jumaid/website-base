<?php

use App\Mail\TemplatedEmail;
use App\Models\BusinessSetting;
use App\Models\EmailTemplate;
use App\Models\Language;
use App\Models\User;
use App\Services\EmailTemplateService;
use App\Services\TranslationService;
use App\Support\EmailTemplateRegistry;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();

    Language::query()->create(['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_rtl' => false, 'is_active' => true, 'is_default' => true]);
    Language::query()->create(['code' => 'dv', 'name' => 'Dhivehi', 'native_name' => 'ދިވެހި', 'is_rtl' => true, 'is_active' => true, 'is_default' => false]);

    Permission::findOrCreate('cms.view', 'web');
    Permission::findOrCreate('cms.manage', 'web');
    $this->editor = User::factory()->create();
    $this->editor->givePermissionTo(['cms.view', 'cms.manage']);
});

test('the index lists every system email, creating missing templates from the defaults', function (): void {
    $this->actingAs($this->editor)
        ->get(route('email-templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/EmailTemplates/Index')
            ->has('templates', count(EmailTemplateRegistry::all()))
            ->where('templates.0.key', array_key_first(EmailTemplateRegistry::all()))
            ->where('templates.0.translated_locales', ['en']));

    expect(EmailTemplate::query()->count())->toBe(count(EmailTemplateRegistry::all()));

    $this->actingAs(User::factory()->create())->get(route('email-templates.index'))->assertForbidden();
    $this->actingAs($this->editor)->get(route('email-templates.show', ['templateKey' => 'nope']))->assertNotFound();
});

test('the show page previews each language with sample data', function (): void {
    $this->actingAs($this->editor)
        ->get(route('email-templates.show', ['templateKey' => EmailTemplateRegistry::STAFF_ALERT]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('management/EmailTemplates/Show')
            ->where('previews.en.subject', 'Background job failed')
            ->where('previews.dv.locale', 'dv')
            ->where('previews.dv.html', fn (string $html): bool => str_contains($html, 'dir="rtl"') && str_contains($html, 'An email could not be sent')));
});

test('templates are rendered in the recipient language, falling back to the default language', function (): void {
    $this->actingAs($this->editor)
        ->patch(route('email-templates.update', ['templateKey' => EmailTemplateRegistry::STAFF_ALERT]), [
            'is_enabled' => true,
            'translations' => [
                ['locale' => 'en', 'subject' => 'Alert: {{ title }}', 'body' => '<p>Hello {{ message }}</p><script>alert(1)</script>'],
                ['locale' => 'dv', 'subject' => 'ފައިސާ ލިބިއްޖެ {{ title }}', 'body' => '<p>{{ message }} ޝުކުރިއްޔާ</p>'],
            ],
        ])
        ->assertSessionHasNoErrors();

    $template = EmailTemplate::query()->where('key', EmailTemplateRegistry::STAFF_ALERT)->with('translations')->sole();
    expect($template->translations->firstWhere('locale', 'en')->body)->not->toContain('<script>');

    $service = app(EmailTemplateService::class);
    $variables = ['title' => 'Boiler', 'message' => '<b>Aisha</b>'];

    $english = $service->render(EmailTemplateRegistry::STAFF_ALERT, 'en', $variables);
    $dhivehi = $service->render(EmailTemplateRegistry::STAFF_ALERT, 'dv', $variables);
    $unknown = $service->render(EmailTemplateRegistry::STAFF_ALERT, 'fr', $variables);

    expect($english['subject'])->toBe('Alert: Boiler')
        ->and($english['html'])->toContain('Hello &lt;b&gt;Aisha&lt;/b&gt;')
        ->and($dhivehi['subject'])->toBe('ފައިސާ ލިބިއްޖެ Boiler')
        ->and($dhivehi['html'])->toContain('dir="rtl"')
        ->and($unknown['locale'])->toBe('en')
        ->and($unknown['subject'])->toBe('Alert: Boiler');
});

test('the default language subject and body are required and only cms managers can edit', function (): void {
    $this->actingAs($this->editor)
        ->patch(route('email-templates.update', ['templateKey' => EmailTemplateRegistry::STAFF_ALERT]), [
            'is_enabled' => true,
            'translations' => [['locale' => 'en', 'subject' => '', 'body' => '']],
        ])
        ->assertSessionHasErrors(['translations.0.subject', 'translations.0.body']);

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('cms.view');

    $this->actingAs($viewer)
        ->patch(route('email-templates.update', ['templateKey' => EmailTemplateRegistry::STAFF_ALERT]), [
            'is_enabled' => false,
            'translations' => [['locale' => 'en', 'subject' => 'x', 'body' => 'y']],
        ])
        ->assertForbidden();
});

test('switched-off templates are not rendered, but the password reset email is always sent', function (): void {
    $service = app(EmailTemplateService::class);
    $service->template(EmailTemplateRegistry::STAFF_ALERT)->update(['is_enabled' => false]);
    $service->template(EmailTemplateRegistry::PASSWORD_RESET)->update(['is_enabled' => false]);

    expect($service->render(EmailTemplateRegistry::STAFF_ALERT, 'en', []))->toBeNull()
        ->and($service->render(EmailTemplateRegistry::PASSWORD_RESET, 'en', []))->not->toBeNull();

    $user = User::factory()->create(['name' => 'Aisha']);
    $mail = (new ResetPassword('token-123'))->toMail($user);

    expect($mail)->toBeInstanceOf(TemplatedEmail::class)
        ->and($mail->renderedSubject)->toBe('Reset your '.config('app.name').' password')
        ->and($mail->renderedHtml)->toContain('token-123')
        ->and($mail->hasTo($user->email))->toBeTrue();
});

test('reset restores the default copy and test emails go to the signed-in editor', function (): void {
    Mail::fake();
    $template = app(EmailTemplateService::class)->template(EmailTemplateRegistry::STAFF_ALERT);
    $template->translations()->update(['subject' => 'Custom subject']);
    $template->translations()->create(['locale' => 'dv', 'subject' => 'Dhivehi', 'body' => '<p>x</p>']);

    $this->actingAs($this->editor)
        ->post(route('email-templates.reset', ['templateKey' => EmailTemplateRegistry::STAFF_ALERT]))
        ->assertSessionHasNoErrors();

    expect($template->translations()->pluck('subject', 'locale')->all())->toBe(['en' => '{{ title }}']);

    $this->actingAs($this->editor)
        ->post(route('email-templates.test', ['templateKey' => EmailTemplateRegistry::STAFF_ALERT]), ['locale' => 'dv'])
        ->assertSessionHasNoErrors();

    Mail::assertSent(TemplatedEmail::class, fn (TemplatedEmail $mail): bool => $mail->hasTo($this->editor->email)
        && $mail->renderedSubject === '[Test] Background job failed');
});

test('auto-translate keeps email placeholders untouched', function (): void {
    BusinessSetting::query()->create(['name' => 'Island Stays', 'google_translate_enabled' => true, 'google_translate_api_key' => 'key']);

    Http::fake(fn (Request $request) => Http::response(['data' => ['translations' => array_map(
        fn (string $text): array => ['translatedText' => str_replace(['Hello', 'Order'], ['ހަލޯ', 'އޯޑަރ'], $text)],
        $request['q'],
    )]]));

    $translated = app(TranslationService::class)->translate([
        'subject' => 'Order {{ title }} & more',
        'body' => '<p>Hello {{ message }}</p>',
    ], 'en', 'dv');

    expect($translated['subject'])->toBe('އޯޑަރ {{ title }} & more')
        ->and($translated['body'])->toBe('<p>ހަލޯ {{ message }}</p>');

    Http::assertSent(fn (Request $request): bool => $request['format'] === 'html'
        && str_contains($request['q'][0], '<span translate="no">{{ title }}</span>'));
});

test('password reset requests still send the reset notification', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});
