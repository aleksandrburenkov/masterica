<?php

namespace Tests\Feature;

use App\Filament\Resources\Techniques\Pages\ListTechniques;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function owner(): User
    {
        return User::where('email', 'owner@korni.local')->firstOrFail();
    }

    /** @return array<string, array{string}> */
    public static function resourceSlugs(): array
    {
        return [
            'techniques' => ['techniques'],
            'masters' => ['masters'],
            'masterclasses' => ['masterclasses'],
            'workshop-sessions' => ['workshop-sessions'],
            'bookings' => ['bookings'],
            'outreach-requests' => ['outreach-requests'],
            'contact-requests' => ['contact-requests'],
            'distance-tariffs' => ['distance-tariffs'],
            'products' => ['products'],
            'product-variants' => ['product-variants'],
            'stock-movements' => ['stock-movements'],
            'orders' => ['orders'],
            'courses' => ['courses'],
            'course-modules' => ['course-modules'],
            'lessons' => ['lessons'],
            'course-enrollments' => ['course-enrollments'],
            'reviews' => ['reviews'],
            'content-pages' => ['content-pages'],
            'legal-documents' => ['legal-documents'],
            'users' => ['users'],
            'audit-logs' => ['audit-logs'],
        ];
    }

    #[DataProvider('resourceSlugs')]
    public function test_resource_index_pages_load(string $slug): void
    {
        $this->actingAs($this->owner())
            ->get('/system_portal/'.$slug)
            ->assertOk();
    }

    /** @return array<string, array{string}> */
    public static function createSlugs(): array
    {
        return [
            'techniques' => ['techniques'],
            'masters' => ['masters'],
            'masterclasses' => ['masterclasses'],
            'workshop-sessions' => ['workshop-sessions'],
            'contact-requests' => ['contact-requests'],
            'distance-tariffs' => ['distance-tariffs'],
            'products' => ['products'],
            'product-variants' => ['product-variants'],
            'courses' => ['courses'],
            'course-modules' => ['course-modules'],
            'lessons' => ['lessons'],
            'course-enrollments' => ['course-enrollments'],
            'reviews' => ['reviews'],
            'content-pages' => ['content-pages'],
            'legal-documents' => ['legal-documents'],
            'users' => ['users'],
        ];
    }

    #[DataProvider('createSlugs')]
    public function test_resource_create_pages_load(string $slug): void
    {
        $this->actingAs($this->owner())
            ->get('/system_portal/'.$slug.'/create')
            ->assertOk();
    }

    public function test_resource_tables_stack_on_mobile(): void
    {
        $this->actingAs($this->owner());

        Livewire::test(ListTechniques::class)
            ->assertSuccessful()
            ->assertSee('fi-ta-table-stacked-on-mobile', false);
    }

    public function test_admin_layout_includes_mobile_adaptations(): void
    {
        $this->actingAs($this->owner())
            ->get('/system_portal')
            ->assertOk()
            ->assertSee('css/admin-mobile.css', false)
            ->assertSee('fi-sidebar-mobile-close', false);
    }
}
