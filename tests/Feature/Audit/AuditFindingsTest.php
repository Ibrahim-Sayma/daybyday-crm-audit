<?php

namespace Tests\Feature\Audit;

use App\Models\Client;
use App\Models\Department;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Role;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\AbstractTestCase;

/**
 * Proof tests for the audit findings. Each test states the SECURE/CORRECT
 * behaviour, so it fails while the finding is present and passes once fixed.
 */
class AuditFindingsTest extends AbstractTestCase
{
    private const PAYLOAD = '<img src=x onerror=alert(1)>';

    // The suite shares one database; roll back so these tests leave nothing behind.
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    #[Test]
    public function an_administrator_cannot_change_an_owners_password(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($this->userWithRole('administrator'));

        $this->patch(route('users.update', $owner->external_id), [
            'name'                  => $owner->name,
            'email'                 => $owner->email,
            'password'              => 'taken-over-123',
            'password_confirmation' => 'taken-over-123',
        ]);

        $this->assertFalse(Hash::check('taken-over-123', $owner->fresh()->password));
    }

    #[Test]
    public function an_administrator_cannot_grant_the_owner_role(): void
    {
        $admin = $this->userWithRole('administrator');
        $this->actingAs($admin);

        $this->patch(route('users.update', $admin->external_id), [
            'name'       => $admin->name,
            'email'      => $admin->email,
            'role'       => Role::where('name', 'owner')->value('id'),
            'department' => Department::query()->value('id'),
        ]);

        Cache::flush();
        $this->assertFalse($admin->fresh()->roles->contains('name', 'owner'));
    }

    #[Test]
    public function client_names_are_escaped_in_the_user_clients_table(): void
    {
        Client::factory()->create(['user_id' => $this->user->id, 'company_name' => self::PAYLOAD]);

        $response = $this->getJson(route('users.clientdata', $this->user->id))->assertOk();

        $this->assertStringNotContainsString(self::PAYLOAD, $response->json('data.0.clientlink'));
    }

    #[Test]
    public function project_titles_are_escaped_in_the_projects_table(): void
    {
        Project::query()->forceDelete();
        Project::factory()->create(['title' => '"><img src=x onerror=alert(1)>']);

        $response = $this->getJson(route('projects.index.data'))->assertOk();

        $this->assertStringNotContainsString('<img', $response->json('data.0.view'));
    }

    #[Test]
    public function a_task_can_be_created_with_an_attached_image(): void
    {
        Storage::fake('local');
        $client = Client::factory()->create();

        $response = $this->post(route('tasks.store'), [
            'title'              => 'Task with image',
            'description'        => 'body',
            'status_id'          => Status::factory()->create(['source_type' => Task::class])->id,
            'user_assigned_id'   => $this->user->id,
            'client_external_id' => $client->external_id,
            'images'             => [UploadedFile::fake()->image('a.png')],
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $this->assertSame(1, Task::where('title', 'Task with image')->first()->documents()->count());
    }

    #[Test]
    public function payments_of_an_invoice_need_the_invoice_permission(): void
    {
        $invoice = Invoice::factory()->create();
        Payment::factory()->create(['invoice_id' => $invoice->id]);
        $this->actingAs(User::factory()->create());

        $this->getJson(route('invoice.paymentsDataTable', $invoice->external_id))->assertForbidden();
    }

    #[Test]
    public function assigning_a_client_to_an_unknown_user_is_not_a_server_error(): void
    {
        $client = Client::factory()->create();

        $response = $this->patch('/clients/updateassign/' . $client->external_id, [
            'user_external_id' => 'does-not-exist',
        ]);

        $this->assertLessThan(500, $response->getStatusCode());
        $this->assertSame($client->user_id, $client->fresh()->user_id);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->withRole($role)->create();
        Cache::flush();

        return $user->fresh();
    }
}
