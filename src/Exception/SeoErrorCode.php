<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

/** The numeric codes of the exceptions in this namespace. They tell the causes of one exception class apart. */
final class SeoErrorCode
{
    /** A required value is missing or blank, or a schema entry is not a schema. */
    public const INVALID_EMPTY_FIELD = 1001;
    public const INVALID_ID = 1002;
    public const INVALID_HTTP_STATUS = 1003;
    public const INVALID_URL = 1004;
    public const INVALID_VALUE = 1005;
    public const NOT_FOUND_BY_ID = 2001;
    /** No active record has this entity, language, and, for a redirect, slug. */
    public const NOT_FOUND_BY_CODE = 2002;
    /** An active record already has this entity, language, and, for a redirect, slug. */
    public const CODE_ALREADY_EXISTS = 3001;
    public const CONFLICT_GENERIC = 4001;
    public const INVALID_CONFIGURATION = 5001;
    public const INVALID_STORED_VALUE = 6001;
}
