<?php

namespace App\CentralLogics;

/**
 * ModuleHelper - Centralized module identification and utilities
 * 
 * aziz: This class prevents hardcoding module IDs throughout the codebase 🔥
 * If Module 3 ID ever changes, we only update it here instead of hunting down all hardcoded 3s 💀
 * 
 * Created: 2025-01-22
 * Purpose: Landing Page optimization - identify promotional module without hardcoding
 */
class ModuleHelper
{
    /**
     * Promotional Module ID (Module 3 - Ecommerce/Hypershella)
     * 
     * aziz: This is the "anchor" module for Landing Page featured content 🔥
     * Landing Page always shows Module 3 banners/offers regardless of user's selected module
     */
    const PROMOTIONAL_MODULE_ID = 3;

    /**
     * Check if a module ID is the promotional module
     * 
     * @param int|string|null $moduleId Module ID to check
     * @return bool True if module is promotional module
     */
    public static function isPromotionalModule($moduleId): bool
    {
        return (int)$moduleId === self::PROMOTIONAL_MODULE_ID;
    }

    /**
     * Get the promotional module ID
     * 
     * @return int Promotional module ID (currently 3)
     */
    public static function getPromotionalModuleId(): int
    {
        return self::PROMOTIONAL_MODULE_ID;
    }

    /**
     * Check if a module ID is the ecommerce module
     * 
     * aziz: Ecommerce and Promotional are the same (Module 3) 🔥
     * Keeping this for future flexibility if they diverge
     * 
     * @param int|string|null $moduleId Module ID to check
     * @return bool True if module is ecommerce module
     */
    public static function isEcommerceModule($moduleId): bool
    {
        return (int)$moduleId === 3;
    }
}








