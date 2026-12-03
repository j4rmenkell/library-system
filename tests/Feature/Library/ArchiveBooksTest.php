<?php

namespace Tests\Feature\Library;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Lab 6: the books list JOINs categories, and deleting a book only archives it
class ArchiveBooksTest extends TestCase
{
    use RefreshDatabase;

    private User $librarian;

    protected function setUp(): void
    {
        parent::setUp();

        $this->librarian = User::factory()->librarian()->create();
    }

    public function test_the_books_list_comes_with_the_joined_category_name(): void
    {
        $norse = Category::factory()->create(['name' => 'Norse Mythology']);
        Book::factory()->create(['title' => 'The Prose Edda', 'category_id' => $norse->id]);
        Book::factory()->create(['title' => 'Circe']);

        $this->actingAs($this->librarian)->get('/books')
            ->assertInertia(fn ($page) => $page->where('books.data.0.title', 'Circe')
                ->where('books.data.1.category_name', 'Norse Mythology'));

        // the joined column can be searched too
        $this->actingAs($this->librarian)->get('/books?search=norse')
            ->assertInertia(fn ($page) => $page->where('books.total', 1)->where('books.data.0.title', 'The Prose Edda'));
    }

    public function test_an_archived_book_leaves_the_shelf_and_shows_in_the_archive(): void
    {
        $book = Book::factory()->create(['title' => 'Mythos']);

        $this->actingAs($this->librarian)->delete("/books/{$book->id}")->assertSessionHas('success');

        $this->assertSoftDeleted($book);
        $this->assertNotNull($book->fresh()->deleted_at);

        $this->actingAs($this->librarian)->get('/books')
            ->assertInertia(fn ($page) => $page->where('books.total', 0));
        $this->actingAs($this->librarian)->get('/books/archived')
            ->assertInertia(fn ($page) => $page->component('books/archived')
                ->where('books.total', 1)
                ->where('books.data.0.title', 'Mythos'));
    }

    public function test_archived_books_are_hidden_from_readers(): void
    {
        $book = Book::factory()->create();
        $book->delete();

        $reader = Member::factory()->withAccount()->create()->user;

        $this->actingAs($reader)->get('/catalog')
            ->assertInertia(fn ($page) => $page->where('books.total', 0));
        $this->actingAs($reader)->post("/catalog/{$book->id}/borrow")->assertNotFound();
    }

    public function test_a_book_can_be_restored(): void
    {
        $book = Book::factory()->create();
        $book->delete();

        $this->actingAs($this->librarian)->patch("/books/{$book->id}/restore")
            ->assertRedirect('/books/archived')
            ->assertSessionHas('success');

        // deleted_at is back to NULL
        $this->assertNotSoftDeleted($book);
        $this->assertDatabaseHas('logs', ['action' => "Restored book {$book->title}"]);
    }

    public function test_only_archived_books_can_be_restored(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->librarian)->patch("/books/{$book->id}/restore")->assertNotFound();
    }

    public function test_the_borrowing_history_still_shows_an_archived_book(): void
    {
        $borrowing = Borrowing::factory()->returned()->create();
        $borrowing->book->delete();

        $this->assertSame($borrowing->book->title, $borrowing->fresh()->book->title);
        $this->actingAs($this->librarian)->get('/borrowings?status=returned')->assertOk();
    }

    public function test_a_category_with_archived_books_cannot_be_deleted(): void
    {
        $book = Book::factory()->create();
        $book->delete();

        $this->actingAs($this->librarian)->delete("/categories/{$book->category_id}")
            ->assertSessionHas('error');

        $this->assertModelExists($book->category);
    }

    public function test_readers_cannot_see_the_archive(): void
    {
        $this->actingAs(User::factory()->create())->get('/books/archived')->assertForbidden();
    }
}
