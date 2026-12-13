<?php

namespace App\Support;

/**
 * Works out which kind of appliance a piece of text is about, so an energy tip
 * is suggested only for appliances the household really owns. A broad category
 * such as "Cooling" is not enough: a fan and an air conditioner share it.
 */
class ApplianceTypes
{
    /** type => words that identify it (matched as whole words, case-insensitive) */
    private const KEYWORDS = [
        'air_conditioner' => ['air conditioner', 'air conditioners', 'air conditioning', 'aircon', 'air con', 'airconditioner', 'ac', 'a/c'],
        'refrigerator' => ['refrigerator', 'refrigerators', 'fridge', 'fridges', 'freezer', 'ref'],
        'fan' => ['fan', 'fans', 'electric fan', 'ceiling fan', 'stand fan', 'exhaust fan'],
        'television' => ['tv', 'tvs', 'television', 'televisions'],
        'washing_machine' => ['washing machine', 'washing machines', 'washer', 'washers'],
        'iron' => ['iron', 'irons', 'flat iron'],
        'rice_cooker' => ['rice cooker', 'rice cookers'],
        'water_heater' => ['water heater', 'water heaters', 'heater'],
        'light' => ['light', 'lights', 'lighting', 'lamp', 'lamps', 'bulb', 'bulbs', 'led'],
        'computer' => ['computer', 'computers', 'laptop', 'laptops', 'pc', 'desktop'],
    ];

    /**
     * @return list<string>
     */
    public static function detect(?string $text): array
    {
        $text = strtolower((string) $text);
        $found = [];

        foreach (self::KEYWORDS as $type => $words) {
            foreach ($words as $word) {
                if (preg_match('/(?<![a-z0-9])'.preg_quote($word, '/').'(?![a-z0-9])/', $text) === 1) {
                    $found[] = $type;
                    break;
                }
            }
        }

        return $found;
    }

    /**
     * The appliance types a tip is about. The title decides; the description is
     * used only when the title names no appliance.
     *
     * @return list<string>
     */
    public static function forTip(string $title, ?string $description): array
    {
        return self::detect($title) ?: self::detect($description);
    }

    /**
     * @param  iterable<string|null>  $applianceNames
     * @return list<string>
     */
    public static function owned(iterable $applianceNames): array
    {
        $types = [];

        foreach ($applianceNames as $name) {
            $types = [...$types, ...self::detect($name)];
        }

        return array_values(array_unique($types));
    }
}
