<?php

declare(strict_types=1);

namespace CoenJacobs\Encore\Inspection;

enum LoaderKind
{
    case Bootstrap;
    case AutoloadReal;
    case AutoloadStatic;
    case ClassMap;
    case Files;
    case JetpackClassMap;
}
