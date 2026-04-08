<?php

namespace App\Services;

class ProjectAnalysisService
{
    // -------------------------------------------------------------------------
    // Keyword maps
    // -------------------------------------------------------------------------

    private const STACK_KEYWORDS = [
        'api'            => ['REST API', 'Laravel', 'Sanctum'],
        'rest'           => ['REST API', 'Laravel', 'Sanctum'],
        'graphql'        => ['GraphQL', 'Laravel Lighthouse'],
        'mobile'         => ['React Native', 'Expo', 'REST API'],
        'app'            => ['React Native', 'Expo', 'REST API'],
        'ios'            => ['Swift', 'Xcode', 'REST API'],
        'android'        => ['Kotlin', 'Android Studio', 'REST API'],
        'dashboard'      => ['Vue.js', 'Inertia.js', 'Laravel', 'Tailwind CSS'],
        'admin'          => ['Laravel Nova', 'Filament', 'Tailwind CSS'],
        'e-commerce'     => ['Laravel', 'Stripe', 'Vue.js', 'Redis'],
        'ecommerce'      => ['Laravel', 'Stripe', 'Vue.js', 'Redis'],
        'loja'           => ['Laravel', 'Stripe', 'Vue.js', 'Redis'],
        'payment'        => ['Stripe', 'Laravel Cashier'],
        'pagamento'      => ['Stripe', 'PagSeguro', 'Laravel Cashier'],
        'chat'           => ['Laravel Echo', 'Pusher', 'WebSocket'],
        'realtime'       => ['Laravel Echo', 'Pusher', 'WebSocket'],
        'notification'   => ['Laravel Notifications', 'FCM', 'Pusher'],
        'auth'           => ['Laravel Sanctum', 'Laravel Breeze'],
        'oauth'          => ['Laravel Socialite'],
        'upload'         => ['Laravel Storage', 'S3', 'Spatie Media Library'],
        'image'          => ['Spatie Media Library', 'Intervention Image', 'S3'],
        'pdf'            => ['DomPDF', 'Laravel Snappy'],
        'report'         => ['Laravel Excel', 'DomPDF'],
        'relatorio'      => ['Laravel Excel', 'DomPDF'],
        'search'         => ['Laravel Scout', 'Meilisearch', 'Algolia'],
        'busca'          => ['Laravel Scout', 'Meilisearch'],
        'queue'          => ['Laravel Queues', 'Redis', 'Horizon'],
        'scheduler'      => ['Laravel Scheduler', 'Cron'],
        'agendamento'    => ['Laravel Scheduler', 'FullCalendar'],
        'map'            => ['Google Maps API', 'Leaflet.js'],
        'mapa'           => ['Google Maps API', 'Leaflet.js'],
        'machine learning' => ['Python', 'FastAPI', 'TensorFlow'],
        'ai'             => ['OpenAI API', 'Python', 'FastAPI'],
        'inteligencia'   => ['OpenAI API', 'Python'],
        'blockchain'     => ['Solidity', 'Web3.js', 'Ethereum'],
        'landing'        => ['Next.js', 'Tailwind CSS', 'Vercel'],
        'site'           => ['Next.js', 'Tailwind CSS'],
        'blog'           => ['Next.js', 'MDX', 'Tailwind CSS'],
        'cms'            => ['Filament', 'Laravel', 'Tailwind CSS'],
        'crm'            => ['Laravel', 'Vue.js', 'Filament'],
        'erp'            => ['Laravel', 'Vue.js', 'PostgreSQL', 'Redis'],
        'microservice'   => ['Docker', 'Kubernetes', 'RabbitMQ'],
        'microservi'     => ['Docker', 'Kubernetes', 'RabbitMQ'],
        'docker'         => ['Docker', 'Docker Compose'],
        'deploy'         => ['CI/CD', 'GitHub Actions', 'Docker'],
        'database'       => ['MySQL', 'PostgreSQL', 'Laravel Eloquent'],
        'banco'          => ['MySQL', 'PostgreSQL', 'Laravel Eloquent'],
        'cache'          => ['Redis', 'Laravel Cache'],
        'multi-tenant'   => ['Laravel Tenancy', 'PostgreSQL Schemas'],
        'multitenant'    => ['Laravel Tenancy', 'PostgreSQL Schemas'],
        'saas'           => ['Laravel Tenancy', 'Stripe', 'Laravel Cashier'],
    ];

    private const COMPLEXITY_KEYWORDS = [
        'simple'         => -1,
        'simples'        => -1,
        'landing'        => -1,
        'básico'         => -1,
        'basico'         => -1,
        'crud'           => 0,
        'dashboard'      => 1,
        'admin'          => 1,
        'auth'           => 1,
        'payment'        => 2,
        'pagamento'      => 2,
        'realtime'       => 2,
        'chat'           => 2,
        'queue'          => 2,
        'upload'         => 1,
        'search'         => 2,
        'report'         => 2,
        'relatorio'      => 2,
        'api'            => 1,
        'mobile'         => 2,
        'microservice'   => 3,
        'microservi'     => 3,
        'blockchain'     => 3,
        'machine learning' => 3,
        'ai'             => 3,
        'saas'           => 3,
        'erp'            => 3,
        'multi-tenant'   => 3,
        'multitenant'    => 3,
        'e-commerce'     => 2,
        'ecommerce'      => 2,
    ];

    // Cost per complexity level (in USD): [min, max]
    private const COST_RANGES = [
        'low'    => [500,   3000],
        'medium' => [3000,  10000],
        'high'   => [10000, 30000],
        'expert' => [30000, 100000],
    ];

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    public function analyze(string $description): array
    {
        $normalized = $this->normalize($description);

        $stack      = $this->suggestStack($normalized);
        $complexity = $this->resolveComplexity($normalized);
        $cost       = $this->estimateCost($complexity);

        return [
            'tech_stack'  => $stack,
            'complexity'  => $complexity,
            'cost'        => $cost,
            'summary'     => $this->buildSummary($stack, $complexity, $cost),
        ];
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function normalize(string $text): string
    {
        return mb_strtolower(trim($text));
    }

    private function suggestStack(string $text): array
    {
        $stack = [];

        foreach (self::STACK_KEYWORDS as $keyword => $technologies) {
            if (str_contains($text, $keyword)) {
                $stack = array_merge($stack, $technologies);
            }
        }

        $stack = array_values(array_unique($stack));

        return $stack ?: ['Laravel', 'MySQL', 'Tailwind CSS'];
    }

    private function resolveComplexity(string $text): string
    {
        $score = 0;

        foreach (self::COMPLEXITY_KEYWORDS as $keyword => $weight) {
            if (str_contains($text, $keyword)) {
                $score += $weight;
            }
        }

        return match (true) {
            $score <= 0 => 'low',
            $score <= 2 => 'medium',
            $score <= 5 => 'high',
            default     => 'expert',
        };
    }

    private function estimateCost(string $complexity): array
    {
        [$min, $max] = self::COST_RANGES[$complexity];

        return [
            'min'      => $min,
            'max'      => $max,
            'currency' => 'USD',
            'label'    => '$' . number_format($min) . ' – $' . number_format($max),
        ];
    }

    private function buildSummary(array $stack, string $complexity, array $cost): string
    {
        $stackList = implode(', ', array_slice($stack, 0, 5));

        return "Complexity: {$complexity}. Suggested stack: {$stackList}. Estimated cost: {$cost['label']}.";
    }
}
