<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;

class SeoSchemaLibrary extends Component
{
    use WithPagination;

    public string $search = '';
    public string $category = '';
    public ?string $viewingType = null;

    public const SCHEMAS = [
        'Organization' => [
            'category' => 'General',
            'description' => 'The organization behind the website. Used to establish trust and brand identity in search results.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => 'My Store',
                'alternateName' => 'MyStore',
                'url' => 'https://mystore.com',
                'logo' => 'https://mystore.com/logo.png',
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'telephone' => '+1-555-123-4567',
                    'contactType' => 'customer service',
                ],
            ],
        ],
        'Website' => [
            'category' => 'General',
            'description' => 'Describes the website itself and enables sitelinks search box in Google.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'My Store',
                'url' => 'https://mystore.com',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => 'https://mystore.com/search?q={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
        'WebPage' => [
            'category' => 'General',
            'description' => 'General web page markup describing the content of any page.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebPage',
                'name' => 'About Us',
                'url' => 'https://mystore.com/about',
                'description' => 'Learn more about our company.',
                'inLanguage' => 'en',
            ],
        ],
        'Product' => [
            'category' => 'Commerce',
            'description' => 'Structured data for products enabling rich results with price, availability, and ratings.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => 'Gaming Laptop X1',
                'image' => 'https://mystore.com/laptop.jpg',
                'description' => 'High performance gaming laptop with RTX graphics.',
                'sku' => 'GL-X1-2026',
                'brand' => ['@type' => 'Brand', 'name' => 'TechBrand'],
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'USD',
                    'price' => '1299.00',
                    'availability' => 'https://schema.org/InStock',
                    'url' => 'https://mystore.com/products/gaming-laptop-x1',
                ],
                'aggregateRating' => [
                    '@type' => 'AggregateRating',
                    'ratingValue' => '4.7',
                    'reviewCount' => '120',
                ],
            ],
        ],
        'Article' => [
            'category' => 'Content',
            'description' => 'Standard article markup for news and informational content.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => 'How to Choose a Laptop',
                'author' => ['@type' => 'Person', 'name' => 'John Doe'],
                'datePublished' => '2026-01-01',
                'dateModified' => '2026-01-15',
                'image' => 'https://mystore.com/article.jpg',
                'publisher' => ['@type' => 'Organization', 'name' => 'My Store'],
                'mainEntityOfPage' => 'https://mystore.com/blog/how-to-choose-a-laptop',
            ],
        ],
        'BlogPosting' => [
            'category' => 'Content',
            'description' => 'Markup specifically for blog posts, enabling rich snippets in search results.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => '10 Productivity Tips',
                'author' => ['@type' => 'Person', 'name' => 'Jane Smith'],
                'datePublished' => '2026-02-10',
                'image' => 'https://mystore.com/blog/post.jpg',
                'publisher' => ['@type' => 'Organization', 'name' => 'My Store'],
            ],
        ],
        'NewsArticle' => [
            'category' => 'Content',
            'description' => 'Markup for news articles eligible for Top Stories rich results.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'headline' => 'Store Opens New Location',
                'datePublished' => '2026-03-01T09:00:00+00:00',
                'dateModified' => '2026-03-01T10:30:00+00:00',
                'author' => ['@type' => 'Person', 'name' => 'Reporter Name'],
                'publisher' => ['@type' => 'Organization', 'name' => 'My Store'],
            ],
        ],
        'FAQPage' => [
            'category' => 'Content',
            'description' => 'Question and answer markup enabling FAQ rich results.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => [
                    ['@type' => 'Question', 'name' => 'Does this include a charger?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Yes, a fast charger is included.']],
                    ['@type' => 'Question', 'name' => 'Is shipping free?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Free shipping on orders over $50.']],
                ],
            ],
        ],
        'BreadcrumbList' => [
            'category' => 'Navigation',
            'description' => 'Shows the page path in search results and improves navigation understanding.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://mystore.com'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Electronics', 'item' => 'https://mystore.com/electronics'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Phones', 'item' => 'https://mystore.com/electronics/phones'],
                ],
            ],
        ],
        'LocalBusiness' => [
            'category' => 'Local',
            'description' => 'Business information for local SEO, enabling the Google Business Profile style results.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'LocalBusiness',
                'name' => 'My Store Downtown',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => '123 Main St',
                    'addressLocality' => 'Springfield',
                    'postalCode' => '62701',
                ],
                'telephone' => '+1-555-123-4567',
                'email' => 'hello@mystore.com',
                'openingHours' => 'Mo-Fr 09:00-18:00',
                'geo' => ['@type' => 'GeoCoordinates', 'latitude' => '39.7817', 'longitude' => '-89.6501'],
            ],
        ],
        'Service' => [
            'category' => 'Local',
            'description' => 'Describes a service offered by the business.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                'name' => 'Express Delivery',
                'description' => 'Same-day delivery for local orders.',
                'provider' => ['@type' => 'Organization', 'name' => 'My Store'],
                'areaServed' => 'Springfield and surrounding areas',
            ],
        ],
        'Person' => [
            'category' => 'General',
            'description' => 'Individual person markup for authors, staff, or team members.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Person',
                'name' => 'John Doe',
                'jobTitle' => 'CEO',
                'email' => 'mailto:john@mystore.com',
                'url' => 'https://mystore.com/team/john-doe',
                'image' => 'https://mystore.com/team/john.jpg',
                'sameAs' => ['https://linkedin.com/in/johndoe', 'https://twitter.com/johndoe'],
            ],
        ],
        'Event' => [
            'category' => 'General',
            'description' => 'Event markup for appointments, launches, sales, or special events.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Event',
                'name' => 'Summer Sale Launch',
                'startDate' => '2026-06-01T09:00:00+00:00',
                'endDate' => '2026-06-03T23:00:00+00:00',
                'location' => ['@type' => 'Place', 'name' => 'My Store Online'],
                'eventStatus' => 'https://schema.org/EventScheduled',
                'description' => 'Up to 50% off selected items.',
            ],
        ],
        'Video' => [
            'category' => 'Media',
            'description' => 'Video content markup enabling video rich results.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'VideoObject',
                'name' => 'Product Review: Gaming Laptop X1',
                'description' => 'In-depth review of the Gaming Laptop X1.',
                'thumbnailUrl' => 'https://mystore.com/videos/thumb.jpg',
                'uploadDate' => '2026-02-01',
                'duration' => 'PT8M30S',
                'contentUrl' => 'https://mystore.com/videos/review.mp4',
                'embedUrl' => 'https://www.youtube.com/embed/abc123',
            ],
        ],
        'Recipe' => [
            'category' => 'Content',
            'description' => 'Recipe markup enabling rich results with cooking time, ingredients, and ratings.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Recipe',
                'name' => 'Chocolate Cake',
                'image' => 'https://mystore.com/recipes/cake.jpg',
                'author' => ['@type' => 'Person', 'name' => 'Chef Alex'],
                'datePublished' => '2026-01-20',
                'prepTime' => 'PT20M',
                'cookTime' => 'PT35M',
                'recipeIngredient' => ['2 cups flour', '1 cup sugar', '1 cup chocolate'],
                'recipeInstructions' => [['@type' => 'HowToStep', 'text' => 'Mix dry ingredients.']],
            ],
        ],
        'Course' => [
            'category' => 'Education',
            'description' => 'Course markup for online or in-person educational offerings.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Course',
                'name' => 'Web Development Basics',
                'description' => 'Learn HTML, CSS, and JavaScript fundamentals.',
                'provider' => ['@type' => 'Organization', 'name' => 'My Store Academy'],
                'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'online', 'startDate' => '2026-04-01'],
            ],
        ],
        'Review' => [
            'category' => 'Commerce',
            'description' => 'Single review markup for a product or service.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'Review',
                'itemReviewed' => ['@type' => 'Product', 'name' => 'Gaming Laptop X1'],
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => '5'],
                'author' => ['@type' => 'Person', 'name' => 'Happy Customer'],
                'reviewBody' => 'Amazing performance and battery life!',
                'datePublished' => '2026-02-15',
            ],
        ],
        'AggregateRating' => [
            'category' => 'Commerce',
            'description' => 'Summary rating markup used within Product or LocalBusiness schemas.',
            'example' => [
                '@type' => 'AggregateRating',
                'ratingValue' => '4.5',
                'reviewCount' => '210',
                'bestRating' => '5',
                'worstRating' => '1',
            ],
        ],
        'Offer' => [
            'category' => 'Commerce',
            'description' => 'Offer markup describing price, availability, and purchase details.',
            'example' => [
                '@type' => 'Offer',
                'priceCurrency' => 'USD',
                'price' => '899.00',
                'priceValidUntil' => '2026-12-31',
                'availability' => 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Organization', 'name' => 'My Store'],
            ],
        ],
        'JobPosting' => [
            'category' => 'General',
            'description' => 'Job listing markup enabling job rich results in Google.',
            'example' => [
                '@context' => 'https://schema.org',
                '@type' => 'JobPosting',
                'title' => 'Store Manager',
                'description' => 'Lead our retail team and drive sales.',
                'datePosted' => '2026-03-01',
                'validThrough' => '2026-04-01',
                'employmentType' => 'FULL_TIME',
                'hiringOrganization' => ['@type' => 'Organization', 'name' => 'My Store'],
                'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'streetAddress' => '123 Main St', 'addressLocality' => 'Springfield']],
            ],
        ],
    ];

    public function view(string $type): void
    {
        $this->viewingType = $type === $this->viewingType ? null : $type;
    }

    public function render()
    {
        $schemas = collect(self::SCHEMAS)
            ->when($this->search, fn ($q) => $q->filter(fn ($s, $type) => str_contains(strtolower($type), strtolower($this->search)) || str_contains(strtolower($s['description']), strtolower($this->search))))
            ->when($this->category, fn ($q) => $q->filter(fn ($s) => $s['category'] === $this->category));

        $categories = collect(self::SCHEMAS)->pluck('category')->unique()->sort()->values();

        return view('livewire.admin.seo-schema-library', [
            'schemas' => $schemas,
            'categories' => $categories,
            'viewing' => $this->viewingType ? self::SCHEMAS[$this->viewingType] ?? null : null,
        ]);
    }
}
