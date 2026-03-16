<?php

namespace Tests\Property;

use Eris\TestTrait;
use Tests\TestCase;

/**
 * Base class for property-based tests using Eris
 * 
 * This class provides the foundation for property-based testing in the Lume Financial Tracker.
 * All property tests should extend this class to ensure consistent configuration and behavior.
 */
abstract class PropertyTestCase extends TestCase
{
    use TestTrait;

    /**
     * Set up the test environment for property-based testing
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Configure Eris for consistent property testing
        $this->minimumEvaluationRatio(0.5);
        $this->shrinkingTimeLimit(60); // 60 seconds for shrinking
    }

    /**
     * Get the number of iterations for property tests from environment
     * Default to 100 iterations as specified in the design document
     */
    protected function getIterations(): int
    {
        return (int) env('ERIS_ITERATIONS', 100);
    }

    /**
     * Helper method to run property tests with consistent configuration
     */
    protected function forAllWithIterations($generator, callable $property): void
    {
        $this->forAll($generator)
            ->withMaxSize(1000)
            ->then($property);
    }
}