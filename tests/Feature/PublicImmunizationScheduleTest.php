<?php

namespace Tests\Feature;

use App\Services\HealthEducationService;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class PublicImmunizationScheduleTest extends TestCase
{
    public function test_schedule_section_is_available_on_the_homepage(): void
    {
        $this->mock(HealthEducationService::class, function ($mock): void {
            $mock->shouldReceive('publishedArticles')->once()->andReturn(new Collection());
        });

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Myanmar National Immunization Guidelines')
            ->assertSee('Rotavirus 1')
            ->assertSee('2–6 months');
    }
}
