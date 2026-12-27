<?php

/**
 * Rector, gating profile, from the code-quality skill's template
 * (UAMS-Web/uams-claude-skills#10). `composer test:refactor` is the gate.
 */

declare(strict_types=1);

use Rector\CodeQuality\Rector\ClassMethod\LocallyCalledStaticMethodToNonStaticRector;
use Rector\CodeQuality\Rector\Expression\InlineIfToExplicitIfRector;
use Rector\CodingStyle\Rector\FuncCall\VersionCompareFuncCallToConstantRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ConstFetch\RemovePhpVersionIdCheckRector;
use Rector\DeadCode\Rector\If_\UnwrapFutureCompatibleIfPhpVersionRector;
use Rector\DeadCode\Rector\Property\RemoveUselessVarTagRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamFromDimFetchKeyUseRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StrictArrayParamDimFetchRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/includes',
        __DIR__.'/tests',
    ])
    ->withRootFiles()
    ->withSkip([
        __DIR__.'/tests/Integration/vendor',
        // WordPress matches hook callbacks by identity: a first-class callable silently
        // breaks remove_action() (D-016 in aether-wordpress-migration-api).
        ArrayToFirstClassCallableRector::class,
        // WordPress files open with `defined('ABSPATH') || exit;`; this rule would rewrite that line as an if block.
        InlineIfToExplicitIfRector::class,
        // The floor guard in the main file is deliberate: it protects a site downgraded
        // underneath an active plugin.
        UnwrapFutureCompatibleIfPhpVersionRector::class => [__DIR__.'/uamswp-bis-regenerate.php'],
        RemovePhpVersionIdCheckRector::class => [__DIR__.'/uamswp-bis-regenerate.php'],
        VersionCompareFuncCallToConstantRector::class => [__DIR__.'/uamswp-bis-regenerate.php'],
        // Sweep-only rules in the shared template; never part of the gate.
        ReadOnlyClassRector::class,
        ReadOnlyPropertyRector::class,
        LocallyCalledStaticMethodToNonStaticRector::class,
        RemoveUselessVarTagRector::class,
        StrictArrayParamDimFetchRector::class,
        AddParamFromDimFetchKeyUseRector::class,
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
    )
    ->withPhpVersion(PhpVersion::PHP_82)
    ->withPhpSets()
    ->withImportNames(importShortClasses: false, removeUnusedImports: false);
