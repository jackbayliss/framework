<?php

namespace Illuminate\Tests\Integration\Queue;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;

class RestoreModelRelationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id');
        });

        Post::create()->comments()->create();
        Post::create()->comments()->create();

        // Give the connection a separate read PDO, so each query logs whether it used the read or write connection...
        DB::connection()->setReadPdo(DB::connection()->getPdo());
    }

    public function testModelRelationsAreRestoredFromTheWriteConnection()
    {
        $serialized = serialize(new PostJob(Post::with('comments')->first()));

        $this->assertSame(['write', 'write'], $this->readWriteTypesWhile(fn () => unserialize($serialized)));
    }

    public function testCollectionRelationsAreRestoredFromTheWriteConnection()
    {
        $serialized = serialize(new PostJob(Post::with('comments')->get()));

        $this->assertSame(['write', 'write'], $this->readWriteTypesWhile(fn () => unserialize($serialized)));
    }

    public function testQueriesUseTheReadConnectionAfterRestoringModels()
    {
        unserialize(serialize(new PostJob(Post::with('comments')->first())));

        $this->assertSame(['read'], $this->readWriteTypesWhile(fn () => Post::first()));
    }

    protected function readWriteTypesWhile(callable $callback): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        return array_column(DB::getQueryLog(), 'readWriteType');
    }
}

class Post extends Model
{
    public $timestamps = false;

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}

class Comment extends Model
{
    public $timestamps = false;
}

class PostJob
{
    use SerializesModels;

    public function __construct(public $posts)
    {
        //
    }
}
