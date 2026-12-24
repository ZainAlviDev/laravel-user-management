<?php

namespace App\Http;

use Attribute;
use Illuminate\Support\Facades\Route as Router;
use ReflectionClass;

#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Route
{
    public function __construct(private string $method, private string $uri) {}

    public static function register(string $controller): void
    {
        foreach ((new ReflectionClass($controller))->getMethods() as $method) {
            foreach ($method->getAttributes(self::class) as $attribute) {
                $route = $attribute->newInstance();
                Router::match([$route->method], $route->uri, [$controller, $method->name]);
            }
        }
    }
}
