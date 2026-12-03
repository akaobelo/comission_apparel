<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class QuoteRequest extends Model
{
    public const CAMPAIGN_WEBSITE = 'website';
    public const CAMPAIGN_FREE_MOCKUP = 'free_mockup_ad';
    public const CAMPAIGN_CANADIAN = 'canadian_ad';
    public const CAMPAIGN_CARIBBEAN = 'caribbean_ad';

    public const CANADIAN_KEYWORDS = [
        'canadian',
        'canada',
    ];

    public const CARIBBEAN_KEYWORDS = [
        'caribbean',
        'jamaican',
        'jamaica',
        'bahamas',
        'bahamian',
        'barbados',
        'trinidad',
    ];

    public const LEAD_STATUSES = [
        'New Inquiry',
        'Contact Attempt #1',
        'Contact Attempt #2',
        'Contact Attempt #3',
        'Profile Created/Store Requested',
        'Designs Completed',
        'Designs Approved',
        'Order Placed',
        'Referral Obtained',
    ];

    public const LEAD_TYPES = [
        'Social Media',
        'SEO',
        'Referral',
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'position_title',
        'email',
        'phone',
        'organization_name',
        'apparel_category',
        'estimated_quantity',
        'package_type',
        'target_delivery_date',
        'design_vision',
        'sales_rep',
        'sales_rep_id',
        'status',
        'lead_status',
        'lead_entry_date',
        'addressed_by',
        'addressed_at',
        'organization_type',
        'lead_source',
        'raw_quantity',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
    ];

    protected function casts(): array
    {
        return [
            'target_delivery_date' => 'date',
            'lead_entry_date'      => 'date',
            'addressed_at'         => 'datetime',
        ];
    }

    public function comments()
    {
        return $this->hasMany(QuoteRequestComment::class)->latest();
    }

    public function effectiveLeadStatus(): string
    {
        return in_array($this->lead_status, self::LEAD_STATUSES, true)
            ? $this->lead_status
            : 'New Inquiry';
    }

    public static function leadStatusOrder(?string $status): int
    {
        $idx = array_search($status ?: 'New Inquiry', self::LEAD_STATUSES, true);
        return $idx === false ? 0 : $idx;
    }

    public static function leadStatusBadgeClasses(?string $status): string
    {
        return match ($status ?: 'New Inquiry') {
            'New Inquiry'                     => 'bg-amber-100 text-amber-800 border-amber-200',
            'Contact Attempt #1'              => 'bg-sky-100 text-sky-800 border-sky-200',
            'Contact Attempt #2'              => 'bg-blue-100 text-blue-800 border-blue-200',
            'Contact Attempt #3'              => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            'Profile Created/Store Requested' => 'bg-violet-100 text-violet-800 border-violet-200',
            'Designs Completed'               => 'bg-purple-100 text-purple-800 border-purple-200',
            'Designs Approved'                => 'bg-teal-100 text-teal-800 border-teal-200',
            'Order Placed'                    => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'Referral Obtained'               => 'bg-green-100 text-green-900 border-green-300',
            default                           => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function salesRepUser()
    {
        return $this->belongsTo(User::class, 'sales_rep_id');
    }

    /**
     * Resolve the lead's canonical campaign category.
     */
    public function campaignCategory(): string
    {
        $campaign = strtolower(trim((string) $this->utm_campaign));

        if ($campaign !== '') {
            foreach (self::CANADIAN_KEYWORDS as $kw) {
                if (str_contains($campaign, $kw)) {
                    return self::CAMPAIGN_CANADIAN;
                }
            }

            foreach (self::CARIBBEAN_KEYWORDS as $kw) {
                if (str_contains($campaign, $kw)) {
                    return self::CAMPAIGN_CARIBBEAN;
                }
            }
        }

        if ($this->lead_source === 'landing_page_free_mockup') {
            return self::CAMPAIGN_FREE_MOCKUP;
        }

        return self::CAMPAIGN_WEBSITE;
    }

    /**
     * Human-readable lead source / campaign label (used in UI badges, CSV exports, and emails).
     */
    public function campaignLabel(): string
    {
        return match ($this->campaignCategory()) {
            self::CAMPAIGN_CANADIAN    => 'Canadian Campaign Ad',
            self::CAMPAIGN_CARIBBEAN   => 'Caribbean Campaign Ad',
            self::CAMPAIGN_FREE_MOCKUP => 'Free Mockup Ad Lead',
            default                    => 'Website Quote Form',
        };
    }

    /**
     * Compact label for space-constrained Overview cards.
     */
    public function campaignShortLabel(): string
    {
        return match ($this->campaignCategory()) {
            self::CAMPAIGN_CANADIAN    => 'Canadian Campaign Ad',
            self::CAMPAIGN_CARIBBEAN   => 'Caribbean Campaign Ad',
            self::CAMPAIGN_FREE_MOCKUP => 'Free Mockup Lead',
            default                    => 'Website',
        };
    }

    /**
     * Display metadata (colors, labels, visibility) for badges and UTM attribution boxes.
     *
     * @return array{category: string, show_badge: bool, label: string, short_label: string, badge_classes: string, box_classes: string, box_label_classes: string}
     */
    public function campaignBadgeMeta(): array
    {
        $category = $this->campaignCategory();

        return match ($category) {
            self::CAMPAIGN_CANADIAN => [
                'category'          => $category,
                'show_badge'        => true,
                'label'             => 'Canadian Campaign Ad',
                'short_label'       => 'Canadian Campaign Ad',
                'badge_classes'     => 'bg-red-100 text-red-800 border-red-200',
                'box_classes'       => 'bg-red-50 border-red-200 text-red-900',
                'box_label_classes' => 'text-red-700',
            ],
            self::CAMPAIGN_CARIBBEAN => [
                'category'          => $category,
                'show_badge'        => true,
                'label'             => 'Caribbean Campaign Ad',
                'short_label'       => 'Caribbean Campaign Ad',
                'badge_classes'     => 'bg-blue-100 text-blue-800 border-blue-200',
                'box_classes'       => 'bg-blue-50 border-blue-200 text-blue-900',
                'box_label_classes' => 'text-blue-700',
            ],
            self::CAMPAIGN_FREE_MOCKUP => [
                'category'          => $category,
                'show_badge'        => true,
                'label'             => 'Free Mockup Ad Lead',
                'short_label'       => 'Free Mockup Lead',
                'badge_classes'     => 'bg-purple-100 text-purple-800 border-purple-200',
                'box_classes'       => 'bg-purple-50 border-purple-200 text-purple-900',
                'box_label_classes' => 'text-purple-700',
            ],
            default => [
                'category'          => $category,
                'show_badge'        => false,
                'label'             => 'Website Quote Form',
                'short_label'       => 'Website',
                'badge_classes'     => 'bg-slate-100 text-slate-700 border-slate-200',
                'box_classes'       => 'bg-purple-50 border-purple-200 text-purple-900',
                'box_label_classes' => 'text-purple-700',
            ],
        };
    }

    /**
     * Filter QuoteRequest queries by campaign category using the same rules as campaignCategory().
     */
    public function scopeCampaignFilter(Builder $query, ?string $filter): Builder
    {
        $applyKeywordGroup = function (Builder $q, array $keywords, bool $negate = false): void {
            if ($negate) {
                foreach ($keywords as $kw) {
                    $q->whereRaw("LOWER(COALESCE(utm_campaign, '')) NOT LIKE ?", ['%' . $kw . '%']);
                }
            } else {
                $q->where(function (Builder $sub) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $sub->orWhereRaw("LOWER(COALESCE(utm_campaign, '')) LIKE ?", ['%' . $kw . '%']);
                    }
                });
            }
        };

        return match ($filter) {
            self::CAMPAIGN_CANADIAN => $query->where(function (Builder $q) use ($applyKeywordGroup) {
                $applyKeywordGroup($q, self::CANADIAN_KEYWORDS, false);
            }),
            self::CAMPAIGN_CARIBBEAN => $query->where(function (Builder $q) use ($applyKeywordGroup) {
                $applyKeywordGroup($q, self::CANADIAN_KEYWORDS, true);
                $applyKeywordGroup($q, self::CARIBBEAN_KEYWORDS, false);
            }),
            self::CAMPAIGN_FREE_MOCKUP => $query->where('lead_source', 'landing_page_free_mockup')
                ->where(function (Builder $q) use ($applyKeywordGroup) {
                    $applyKeywordGroup($q, self::CANADIAN_KEYWORDS, true);
                    $applyKeywordGroup($q, self::CARIBBEAN_KEYWORDS, true);
                }),
            self::CAMPAIGN_WEBSITE => $query->where(function (Builder $q) {
                    $q->whereNull('lead_source')
                      ->orWhere('lead_source', '!=', 'landing_page_free_mockup');
                })
                ->where(function (Builder $q) use ($applyKeywordGroup) {
                    $applyKeywordGroup($q, self::CANADIAN_KEYWORDS, true);
                    $applyKeywordGroup($q, self::CARIBBEAN_KEYWORDS, true);
                }),
            default => $query,
        };
    }

    /**
     * Return aggregate counts across all 4 campaign categories plus overall total.
     *
     * @return array{all: int, website: int, free_mockup_ad: int, canadian_ad: int, caribbean_ad: int}
     */
    public static function campaignCounts(): array
    {
        return [
            'all'                      => static::count(),
            self::CAMPAIGN_WEBSITE     => static::campaignFilter(self::CAMPAIGN_WEBSITE)->count(),
            self::CAMPAIGN_FREE_MOCKUP => static::campaignFilter(self::CAMPAIGN_FREE_MOCKUP)->count(),
            self::CAMPAIGN_CANADIAN    => static::campaignFilter(self::CAMPAIGN_CANADIAN)->count(),
            self::CAMPAIGN_CARIBBEAN   => static::campaignFilter(self::CAMPAIGN_CARIBBEAN)->count(),
        ];
    }
}
