<?php

use App\Models\User;
use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

test('authenticated users can proxy a completion to DeepSeek using the server key', function () {
    config(['services.deepseek.api_key' => 'server-test-key']);
    Http::fake([
        'https://api.deepseek.com/chat/completions' => Http::response([
            'choices' => [[
                'message' => ['content' => 'Generated content'],
                'finish_reason' => 'stop',
            ]],
        ]),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.deepseek.completions'), [
            'messages' => [['role' => 'user', 'content' => 'Write a short report note.']],
            'temperature' => 0.4,
            'max_tokens' => 512,
            'json_mode' => true,
        ])
        ->assertOk()
        ->assertExactJson([
            'content' => 'Generated content',
            'finish_reason' => 'stop',
        ]);

    Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://api.deepseek.com/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer server-test-key')
        && $request['model'] === 'deepseek-flash'
        && $request['thinking'] === ['type' => 'disabled']
        && $request['response_format'] === ['type' => 'json_object']);
});

test('users can use a request key without replacing the server key', function () {
    config(['services.deepseek.api_key' => 'server-test-key']);
    Http::fake([
        'https://api.deepseek.com/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => 'Generated content'], 'finish_reason' => 'stop']],
        ]),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.deepseek.completions'), [
            'api_key' => 'request-test-key',
            'messages' => [['role' => 'user', 'content' => 'Write a short report note.']],
        ])
        ->assertOk();

    Http::assertSent(fn (HttpRequest $request) => $request->hasHeader('Authorization', 'Bearer request-test-key'));
});

test('the completion endpoint reports missing credentials without calling DeepSeek', function () {
    config(['services.deepseek.api_key' => null]);
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.deepseek.completions'), [
            'messages' => [['role' => 'user', 'content' => 'Write a short report note.']],
        ])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Masukkan DeepSeek API Key atau atur DEEPSEEK_API_KEY di server.');

    Http::assertNothingSent();
});

test('DeepSeek upstream errors are returned to the caller', function () {
    config(['services.deepseek.api_key' => 'server-test-key']);
    Http::fake([
        'https://api.deepseek.com/chat/completions' => Http::response([
            'error' => ['message' => 'Rate limit reached'],
        ], 429),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('ai.deepseek.completions'), [
            'messages' => [['role' => 'user', 'content' => 'Write a short report note.']],
        ])
        ->assertStatus(429)
        ->assertJsonPath('message', 'Rate limit reached');
});

test('the module generator page is wired to the DeepSeek proxy', function () {
    $school = School::create(['nama_sekolah' => 'Sekolah Modul']);
    $user = User::factory()->create(['school_id' => $school->id]);

    AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->get(route('modul.generator'))
        ->assertOk()
        ->assertSee('DeepSeek API Key')
        ->assertSee('chat.deepseek.com')
        ->assertSee('deepseek\/completions', false)
        ->assertDontSee('Gemini');
});
