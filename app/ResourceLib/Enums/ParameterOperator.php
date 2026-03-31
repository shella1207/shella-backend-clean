<?php

namespace App\ResourceLib\Enums;

enum ParameterOperator:string {
    case equals=' = ';
    case notEqual = ' != ';
    case biggerThan = ' > ';
    case biggerThanOrEquals = ' >= ';
    case lowerThan = '<';
    case lowerThanOrEquals = ' <= ';
}
