<?php

namespace Tests\Unit\Repositories;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Repositories\BaseRepository;
use App\Models\User;

class BaseRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected BaseRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = new BaseRepository('User');
    }

    public function test_create_user()
    {
        $user = $this->repo->create([
            'name' => 'Test A User',
            'email' => 'test@example.com',
            'password' => bcrypt('secret'),
            'account_source' => 'test',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertInstanceOf(User::class, $user);
    }

    public function test_find_by_id()
    {
        $user = User::factory()->create();

        $found = $this->repo->findById($user->id);

        $this->assertEquals($user->id, $found->id);
    }

    public function test_find_by_name()
    {
        $user = User::factory()->create([
            'name' => 'Unique Test Name',
        ]);

        $found = $this->repo->findByName($user->name);

        $this->assertEquals($user->name, $found->name);
    }

    public function test_update()
    {
        $user = User::factory()->create([
            'name' => 'Old M Name',
        ]);

        $updated = $this->repo->update($user->id, [
            'name' => 'New',
        ]);

        $this->assertEquals('New', $updated->name);
    }

    public function test_delete()
    {
        $user = User::factory()->create();

        $deleted = $this->repo->delete($user->id);

        $this->assertTrue($deleted);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_all_by_role()
    {
        User::factory()->count(3)->create();

        $result = $this->repo->allByRole('guest');

        // paginator assertions
        $this->assertEquals(3, $result->total());
        $this->assertCount(3, $result->items());
    }
}
