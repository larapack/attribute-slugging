<?php

namespace Larapack\AttributeSlugging\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Larapack\AttributeSlugging\Sluggable;
use LogicException;

class SluggableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('posts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title')->nullable();
            $table->string('slug')->nullable();
            $table->softDeletes();
        });

        Schema::create('people', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('name_slug')->nullable();
        });
    }

    public function testASlugIsGeneratedOnCreate()
    {
        $post = Post::create(['title' => 'Hello World']);

        $this->assertSame('hello-world', $post->slug);
    }

    public function testTheSlugAttributeReturnsTheStoredSlug()
    {
        Post::create(['title' => 'Hello World']);

        // Regression: a `slug` column used to return the trait's config array.
        $this->assertSame('hello-world', Post::first()->slug);
    }

    public function testDuplicatesGetACounter()
    {
        $this->assertSame('mark', Post::create(['title' => 'Mark'])->slug);
        $this->assertSame('mark-2', Post::create(['title' => 'Mark'])->slug);
        $this->assertSame('mark-3', Post::create(['title' => 'Mark'])->slug);
    }

    public function testSimilarSlugsAreNotTreatedAsDuplicates()
    {
        Post::create(['title' => 'Mark Topper']);

        $this->assertSame('mark', Post::create(['title' => 'Mark'])->slug);
    }

    public function testSavingAgainKeepsTheSameSlug()
    {
        $post = Post::create(['title' => 'Mark']);

        $post->title = 'Something else';
        $post->save();

        $this->assertSame('mark', $post->fresh()->slug);
    }

    public function testAnEmptiedSlugIsGeneratedAgainOnUpdate()
    {
        $post = Post::create(['title' => 'Mark']);

        $post->update(['title' => 'Renamed', 'slug' => null]);

        $this->assertSame('renamed', $post->fresh()->slug);
    }

    public function testAnExplicitSlugIsKeptAndMadeUnique()
    {
        Post::create(['title' => 'One', 'slug' => 'custom']);

        $this->assertSame('custom-2', Post::create(['title' => 'Two', 'slug' => 'custom'])->slug);
    }

    public function testSlugsWithQuotesAndWildcardsAreSafe()
    {
        Post::create(['title' => 'One', 'slug' => "it's_100%"]);

        $this->assertSame("it's_100%-2", Post::create(['title' => 'Two', 'slug' => "it's_100%"])->slug);
    }

    public function testSoftDeletedRowsStillReserveTheirSlug()
    {
        Post::create(['title' => 'Mark'])->delete();

        $this->assertSame('mark-2', Post::create(['title' => 'Mark'])->slug);
    }

    public function testSlugsCanBeMadeFromSeveralAttributes()
    {
        $person = Person::create(['first_name' => 'Taylor', 'last_name' => 'Otwell']);

        $this->assertSame('taylor_otwell', $person->name_slug);
    }

    public function testAnEmptySlugThrows()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Slug attribute [slug] can not be empty.');

        Post::create(['title' => '!!!']);
    }
}

class Post extends Model
{
    use Sluggable;
    use SoftDeletes;

    protected $guarded = [];
    protected $slug = ['slug' => 'title'];
    public $timestamps = false;
}

class Person extends Model
{
    use Sluggable;

    const SLUG_SEPARATOR = '_';

    protected $table = 'people';
    protected $guarded = [];
    protected $slug = ['name_slug' => ['first_name', 'last_name']];
    public $timestamps = false;
}
