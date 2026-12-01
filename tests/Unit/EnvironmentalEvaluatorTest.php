<?php

namespace Tests\Unit;

use App\Services\EnvironmentalEvaluator;
use PHPUnit\Framework\TestCase;

class EnvironmentalEvaluatorTest extends TestCase
{
    private EnvironmentalEvaluator $evaluator;

    protected function setUp(): void
    {
        $this->evaluator = new EnvironmentalEvaluator;
    }

    public function test_maximum_limit_states(): void
    {
        $this->assertSame('within_limit', $this->evaluator->evaluate(148, null, 200, 0.2));
        $this->assertSame('near_limit', $this->evaluator->evaluate(170, null, 200, 0.2));
        $this->assertSame('outside_limit', $this->evaluator->evaluate(201, null, 200, 0.2));
    }

    public function test_range_states(): void
    {
        $this->assertSame('within_limit', $this->evaluator->evaluate(7.5, 6.5, 9.0, 0.2));
        $this->assertSame('near_limit', $this->evaluator->evaluate(8.7, 6.5, 9.0, 0.2));
        $this->assertSame('outside_limit', $this->evaluator->evaluate(6.2, 6.5, 9.0, 0.2));
    }

    public function test_minimum_limit_and_not_applicable(): void
    {
        $this->assertSame('near_limit', $this->evaluator->evaluate(5.5, 5, null, 0.2));
        $this->assertSame('within_limit', $this->evaluator->evaluate(8, 5, null, 0.2));
        $this->assertSame('not_applicable', $this->evaluator->evaluate(6, null, null, 0, true));
    }
}
