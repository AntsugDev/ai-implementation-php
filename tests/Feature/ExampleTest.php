<?php

namespace Tests\Feature;

use App\Models\DatasetModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_login_page_is_rendered_by_inertia(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Auth/Login'));
    }

    public function test_login_accepts_the_seeded_user(): void
    {
        User::factory()->create([
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin@123...'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@admin.com',
            'password' => 'admin@123...',
        ]);

        $response->assertRedirect('/chat');
        $this->assertAuthenticated();
    }

    public function test_chat_page_requires_authentication(): void
    {
        $this->get('/chat')->assertRedirect('/login');
    }

    public function test_chat_page_is_rendered_by_inertia(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/chat');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Chat/Index'));
    }

    public function test_arriving_on_chat_clears_previous_conversation_state(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->withSession([
                'chat_messages' => [['role' => 'user', 'content' => 'Messaggio vecchio']],
                'chat_conversation_id' => 'conversation-id',
                'chat_custom_id' => 'custom-id',
                'chat_pending_approvals' => [['id' => 'approval-id']],
                'chat_approval_decisions' => ['approval-id' => true],
            ])
            ->get('/chat');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Chat/Index')
            ->where('messages', [])
            ->where('pendingApprovals', []));
        $response->assertSessionMissing('chat_conversation_id');
        $response->assertSessionMissing('chat_pending_approvals');
    }

    public function test_clearing_chat_removes_messages_and_conversation_state(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->withSession([
                'chat_messages' => [['role' => 'user', 'content' => 'Messaggio precedente']],
                'chat_conversation_id' => 'conversation-id',
                'chat_custom_id' => 'custom-id',
                'chat_initial_message' => 'Bozza precedente',
                'chat_pending_approvals' => [['id' => 'approval-id']],
                'chat_approval_decisions' => ['approval-id' => true],
            ])
            ->postJson('/api/chat/clear');

        $response->assertOk()->assertJson(['cleared' => true]);
        $response->assertSessionMissing('chat_messages');
        $response->assertSessionMissing('chat_conversation_id');
        $response->assertSessionMissing('chat_initial_message');
        $response->assertSessionMissing('chat_custom_id');
        $response->assertSessionMissing('chat_pending_approvals');
        $response->assertSessionMissing('chat_approval_decisions');
    }

    public function test_approval_decision_must_match_a_pending_approval(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->postJson('/api/chat/approvals', [
                'approval_id' => 'unknown-approval',
                'approved' => true,
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('error', 'La richiesta di approvazione non è più disponibile.');
    }

    public function test_products_page_requires_authentication(): void
    {
        $this->get('/products')->assertRedirect('/login');
    }

    public function test_products_page_renders_the_minimal_inertia_page(): void
    {
        DatasetModel::create([
            'prodotto' => 'Prodotto test',
            'tipo' => 'Categoria test',
            'marca' => 'Marca test',
            'prezzo' => 12.5,
            'sconto_percentuale' => 5,
            'quantita_scaffale' => 3,
            'quantita_magazzino' => 7,
        ]);

        $response = $this->actingAs(User::factory()->create())->get('/products');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Products/Index'));
    }

    public function test_products_list_returns_five_records_from_requested_offset(): void
    {
        foreach (range(1, 7) as $number) {
            DatasetModel::create([
                'prodotto' => "Prodotto {$number}",
                'tipo' => 'Categoria test',
                'marca' => 'Marca test',
                'prezzo' => 12.5,
                'sconto_percentuale' => 5,
                'quantita_scaffale' => 3,
                'quantita_magazzino' => 7,
            ]);
        }

        $response = $this->actingAs(User::factory()->create())
            ->postJson('/products', ['offset' => 1]);

        $response->assertOk();
        $response->assertJsonCount(2, 'datasets')
            ->assertJsonPath('datasets.0.prodotto', 'Prodotto 6')
            ->assertJsonPath('pagination.total', 7);
    }

    public function test_products_list_filters_by_product_name(): void
    {
        DatasetModel::create(['prodotto' => 'Caffè Arabica']);
        DatasetModel::create(['prodotto' => 'Tè verde']);

        $response = $this->actingAs(User::factory()->create())
            ->postJson('/products', ['offset' => 0, 'search' => 'Arabica']);

        $response->assertOk();
        $response->assertJsonCount(1, 'datasets')
            ->assertJsonPath('datasets.0.prodotto', 'Caffè Arabica')
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('search', 'Arabica');
    }

    public function test_orders_page_requires_authentication(): void
    {
        $this->get('/ordini')->assertRedirect('/login');
    }
}
