<?php

namespace Larapack\AttributeSlugging;

use Illuminate\Support\Str;
use LogicException;

trait Sluggable
{
    /*
     * Map each slug attribute to the attribute(s) it is generated from:
     *
     * protected $slug = [
     *     'slug' => 'title',
     *     'name_slug' => ['first_name', 'last_name'],
     *     'author_slug' => 'author.name', // dotted notation reads relations
     * ];
     */

    /**
     * Boot the Sluggable trait for a model.
     *
     * @return void
     */
    public static function bootSluggable()
    {
        static::creating(function ($model) {
            $model->slugAttributes();
        });

        static::updating(function ($model) {
            $model->slugAttributes();
        });
    }

    /**
     * Get the slug attributes and the attributes they are generated from.
     *
     * @return array
     */
    public function getSluggableAttributes()
    {
        return property_exists($this, 'slug') && is_array($this->slug) ? $this->slug : [];
    }

    /**
     * Fill in every slug attribute, used before saving.
     *
     * @return void
     */
    public function slugAttributes()
    {
        foreach ($this->getSluggableAttributes() as $slugAttribute => $sourceAttributes) {
            $this->setSluggedValue($slugAttribute, $sourceAttributes);
        }
    }

    /**
     * Set a single slug attribute.
     *
     * An empty slug is generated from the source attribute(s). A slug that is
     * already set is kept, and only gets a suffix if another row uses it.
     *
     * @param string       $slugAttribute    Attribute to store the slug in.
     * @param string|array $sourceAttributes Attribute(s) to generate the slug from.
     * @param int          $maxLength        Maximum length of the text the slug is made from.
     *
     * @return string
     */
    public function setSluggedValue($slugAttribute, $sourceAttributes, $maxLength = 240)
    {
        $slug = (string) $this->getAttribute($slugAttribute);

        if ($slug === '') {
            $parts = [];

            foreach ((array) $sourceAttributes as $attribute) {
                $parts[] = (string) $this->getSluggableSourceAttributeValue($attribute);
            }

            $text = mb_substr(trim(implode(' ', $parts)), 0, $maxLength);
            $slug = Str::slug($text, $this->getSluggableSeparator());
        }

        if ($slug === '') {
            throw new LogicException("Slug attribute [{$slugAttribute}] can not be empty.");
        }

        $slug = $this->getSluggableUniqueAttributeValue($slugAttribute, $slug);

        $this->setAttribute($slugAttribute, $slug);

        return $slug;
    }

    /**
     * Make a slug unique by adding a counter suffix when it is taken: "mark", "mark-2", "mark-3".
     *
     * @param string $name  The column name.
     * @param string $value The desired slug.
     *
     * @return string
     */
    protected function getSluggableUniqueAttributeValue($name, $value)
    {
        $separator = $this->getSluggableSeparator();
        $base = rtrim(trim($value), $separator);

        // Soft deleted rows still hold their slug, so ignore global scopes.
        $query = $this->newQueryWithoutScopes()->where(function ($query) use ($name, $base, $separator) {
            $query->where($name, $base)->orWhere($name, 'like', $base.$separator.'%');
        });

        if ($this->exists) {
            $query->where($this->getKeyName(), '!=', $this->getKey());
        }

        $taken = array_map('mb_strtolower', $query->pluck($name)->all());

        if (! in_array(mb_strtolower($base), $taken, true)) {
            return $base;
        }

        $pattern = '/^'.preg_quote(mb_strtolower($base.$separator), '/').'(\d+)$/u';
        $highest = 1;

        foreach ($taken as $slug) {
            if (preg_match($pattern, $slug, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return $base.$separator.($highest + 1);
    }

    /**
     * Get a source value, using dotted notation for relations, eg: author.name.
     *
     * @param string $key
     *
     * @return mixed
     */
    protected function getSluggableSourceAttributeValue($key)
    {
        if (strpos($key, '.') === false) {
            return $this->getAttribute($key);
        }

        $value = $this;

        foreach (explode('.', $key) as $part) {
            if (! isset($value[$part])) {
                return null;
            }

            $value = $value[$part];
        }

        return $value;
    }

    /**
     * Get the slug separator. Define a SLUG_SEPARATOR constant on the model to change it.
     *
     * @return string
     */
    public function getSluggableSeparator()
    {
        return defined('static::SLUG_SEPARATOR') ? static::SLUG_SEPARATOR : '-';
    }
}
