# Attribute Slugging

[![Latest Version on Packagist](https://img.shields.io/packagist/v/larapack/attribute-slugging.svg?style=flat-square)](https://packagist.org/packages/larapack/attribute-slugging)
[![Total Downloads](https://img.shields.io/packagist/dt/larapack/attribute-slugging.svg?style=flat-square)](https://packagist.org/packages/larapack/attribute-slugging)
[![PHP Version](https://img.shields.io/packagist/dependency-v/larapack/attribute-slugging/php.svg?style=flat-square)](https://packagist.org/packages/larapack/attribute-slugging)
[![Laravel](https://img.shields.io/badge/laravel-6%20%E2%80%93%2013-FF2D20.svg?style=flat-square&logo=laravel&logoColor=white)](#compatibility)
[![Tests](https://img.shields.io/github/actions/workflow/status/larapack/attribute-slugging/tests.yml?branch=master&label=tests&style=flat-square)](https://github.com/larapack/attribute-slugging/actions/workflows/tests.yml)
[![License](https://img.shields.io/packagist/l/larapack/attribute-slugging.svg?style=flat-square)](LICENSE)

Automatically generate a **unique slug** for your Eloquent models when they're saved. It works on any database Laravel supports.

```php
Post::create(['title' => 'Hello World'])->slug; // "hello-world"
Post::create(['title' => 'Hello World'])->slug; // "hello-world-2"
```

## Installation

```bash
composer require larapack/attribute-slugging
```

## Usage

Add the `Sluggable` trait and map each slug attribute to the attribute(s) it's made from:

```php
use Illuminate\Database\Eloquent\Model;
use Larapack\AttributeSlugging\Sluggable;

class Post extends Model
{
    use Sluggable;

    protected $slug = [
        'slug' => 'title',
    ];
}
```

### Several source attributes

```php
protected $slug = [
    'name_slug' => ['first_name', 'last_name'], // "taylor-otwell"
];
```

### Relations

Use dotted notation to build a slug from a related model:

```php
protected $slug = [
    'author_slug' => 'author.name',
];
```

### Custom separator

```php
class Person extends Model
{
    use Sluggable;

    const SLUG_SEPARATOR = '_'; // "taylor_otwell"
}
```

## How slugs are chosen

- **Empty slug:** generated from the source attribute(s) when the model is created, or when you set the slug back to `null` and save.
- **Slug you set yourself:** kept as you wrote it, with a counter added only if another row already uses it.
- **Duplicates:** get a counter, so `mark`, `mark-2`, `mark-3`. Slugs that only look similar, such as `mark-topper`, don't count.
- **Updates:** saving a model again keeps its slug, even if the title changed, so your URLs don't break.
- **Soft deleted rows** still reserve their slug, so restoring them never causes a clash.

Add a unique index to the slug column to be safe against two requests saving the same slug at the same moment.

## Upgrading from 1.x

- The `getSlugAttribute()` method is now called `getSluggableAttributes()`. The old name was treated by Eloquent as an accessor, so `$model->slug` returned the trait's settings instead of the slug.
- The first duplicate now gets `-2`, as these docs always said; 1.x added `-1`. Existing slugs are left alone.
- Duplicate checks no longer use MySQL-only `RLIKE`, so the trait now works on SQLite, PostgreSQL and SQL Server too.

## Compatibility

| larapack/attribute-slugging | Laravel | PHP |
|---|---|---|
| 2.x | 6 – 13 | 7.2 – 8.5 |
| 1.x | 5.x | 5.5+ |

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for what changed between releases.

## Contributing

Contributions are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE) for details.
