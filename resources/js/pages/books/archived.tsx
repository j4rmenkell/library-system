import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { BookCover } from '@/components/library/book-cover';
import { ConfirmDialog } from '@/components/library/confirm-dialog';
import { capsButton, TextInput } from '@/components/library/form-controls';
import { LedgerTable, SrOnly, Td, Th } from '@/components/library/ledger-table';
import { PageBody, PageHeader } from '@/components/library/page-header';
import { Pagination } from '@/components/library/pagination';
import { Button } from '@/components/ui/button';
import { LIMITS } from '@/lib/limits';
import { archived, index, restore } from '@/routes/books';
import type { Book, Paginated } from '@/types';

// Books that were archived (soft deleted). Restoring puts them back on the shelf
export default function BooksArchived({
    books,
    filters,
}: {
    books: Paginated<Book>;
    filters: { search?: string };
}) {
    const [restoring, setRestoring] = useState<Book | null>(null);

    return (
        <>
            <Head title="Archived books" />
            <PageBody>
                <PageHeader
                    title="Archive"
                    description={`${books.total} archived ${books.total === 1 ? 'book' : 'books'}. They're hidden from the shelf and the catalog until restored.`}
                    actions={
                        <Button
                            asChild
                            variant="outline"
                            className={capsButton}
                        >
                            <Link href={index()}>Back to books</Link>
                        </Button>
                    }
                />

                <Form
                    {...archived.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2.5"
                >
                    <label htmlFor="search" className="sr-only">
                        Search archived books
                    </label>
                    <TextInput
                        id="search"
                        name="search"
                        maxLength={LIMITS.search}
                        type="search"
                        placeholder="Title, author or category"
                        defaultValue={filters.search}
                        className="flex-[1_1_260px]"
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        size="lg"
                        className={capsButton}
                    >
                        Search
                    </Button>
                </Form>

                <LedgerTable minWidth={680}>
                    <thead>
                        <tr>
                            <Th>Title</Th>
                            <Th>Category</Th>
                            <Th>Archived on</Th>
                            <Th>
                                <SrOnly>Actions</SrOnly>
                            </Th>
                        </tr>
                    </thead>
                    <tbody>
                        {books.data.length === 0 && (
                            <tr>
                                <Td className="text-dust">
                                    Nothing in the archive.
                                </Td>
                            </tr>
                        )}
                        {books.data.map((book) => (
                            <tr key={book.id}>
                                <Td>
                                    <div className="flex items-center gap-3">
                                        <BookCover
                                            book={book}
                                            size="xs"
                                            className="w-8 flex-none opacity-70"
                                        />
                                        <div>
                                            <div className="font-semibold">
                                                {book.title}
                                            </div>
                                            <div className="text-sm text-dust">
                                                {book.author}
                                            </div>
                                        </div>
                                    </div>
                                </Td>
                                <Td>{book.category_name}</Td>
                                <Td className="whitespace-nowrap text-bone-soft">
                                    {book.deleted_at &&
                                        new Date(
                                            book.deleted_at,
                                        ).toLocaleDateString(undefined, {
                                            dateStyle: 'medium',
                                        })}
                                </Td>
                                <Td align="right" className="whitespace-nowrap">
                                    <button
                                        type="button"
                                        onClick={() => setRestoring(book)}
                                        className="text-copper-bright underline underline-offset-3"
                                    >
                                        Restore
                                    </button>
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </LedgerTable>

                <Pagination page={books} noun="books" />
            </PageBody>

            <ConfirmDialog
                open={restoring !== null}
                onOpenChange={(open) => !open && setRestoring(null)}
                title={`Restore ${restoring?.title}?`}
                description="It goes back on the shelf and shows in the catalog again."
                confirmLabel="Restore book"
                onConfirm={() =>
                    restoring &&
                    router.patch(
                        restore.url(restoring.id),
                        {},
                        { onFinish: () => setRestoring(null) },
                    )
                }
            />
        </>
    );
}

BooksArchived.layout = {
    breadcrumbs: [
        { title: 'Books', href: index() },
        { title: 'Archive', href: archived() },
    ],
};
