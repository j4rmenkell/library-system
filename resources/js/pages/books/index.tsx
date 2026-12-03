import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { BookCover } from '@/components/library/book-cover';
import { ConfirmDialog } from '@/components/library/confirm-dialog';
import {
    capsButton,
    SelectInput,
    TextInput,
} from '@/components/library/form-controls';
import { LedgerTable, SrOnly, Td, Th } from '@/components/library/ledger-table';
import { PageBody, PageHeader } from '@/components/library/page-header';
import { Pagination } from '@/components/library/pagination';
import { StatusMarker } from '@/components/library/status-marker';
import { Button } from '@/components/ui/button';
import { archived, create, destroy, edit, index } from '@/routes/books';
import type { Book, Category, Paginated } from '@/types';
import { LIMITS } from '@/lib/limits';

type Filters = { search?: string; category?: string; status?: string };

export default function BooksIndex({
    books,
    categories,
    filters,
}: {
    books: Paginated<Book>;
    categories: Category[];
    filters: Filters;
}) {
    const [archiving, setArchiving] = useState<Book | null>(null);

    return (
        <>
            <Head title="Books" />
            <PageBody>
                <PageHeader
                    title="Books"
                    description={`${books.total} in the collection.`}
                    actions={
                        <>
                            <Button
                                asChild
                                variant="outline"
                                className={capsButton}
                            >
                                <Link href={archived()}>Archive</Link>
                            </Button>
                            <Button asChild className={capsButton}>
                                <Link href={create()}>Add a book</Link>
                            </Button>
                        </>
                    }
                />

                {/* A GET form: submitting puts the filters in the URL */}
                <Form
                    {...index.form()}
                    options={{ preserveState: true }}
                    className="flex flex-wrap gap-2.5"
                >
                    <label htmlFor="search" className="sr-only">
                        Search books
                    </label>
                    <TextInput
                        id="search"
                        name="search"
                        maxLength={LIMITS.search}
                        type="search"
                        placeholder="Title, author, category or ISBN"
                        defaultValue={filters.search}
                        className="flex-[1_1_260px]"
                    />
                    <label htmlFor="category" className="sr-only">
                        Category
                    </label>
                    <SelectInput
                        id="category"
                        name="category"
                        defaultValue={filters.category ?? ''}
                        className="flex-[0_1_220px]"
                    >
                        <option value="">All categories</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </SelectInput>
                    <label htmlFor="status" className="sr-only">
                        Status
                    </label>
                    <SelectInput
                        id="status"
                        name="status"
                        defaultValue={filters.status ?? ''}
                        className="flex-[0_1_170px]"
                    >
                        <option value="">Any status</option>
                        <option value="available">Available</option>
                        <option value="borrowed">Borrowed</option>
                    </SelectInput>
                    <Button
                        type="submit"
                        variant="outline"
                        size="lg"
                        className={capsButton}
                    >
                        Filter
                    </Button>
                </Form>

                <LedgerTable minWidth={780}>
                    <thead>
                        <tr>
                            <Th>Title</Th>
                            <Th>ISBN</Th>
                            <Th>Category</Th>
                            <Th>Year</Th>
                            <Th>Status</Th>
                            <Th>
                                <SrOnly>Actions</SrOnly>
                            </Th>
                        </tr>
                    </thead>
                    <tbody>
                        {books.data.map((book) => (
                            <tr key={book.id}>
                                <Td>
                                    <div className="flex items-center gap-3">
                                        <BookCover
                                            book={book}
                                            size="xs"
                                            className="w-8 flex-none"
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
                                <Td className="whitespace-nowrap text-bone-soft tabular-nums">
                                    {book.isbn}
                                </Td>
                                <Td>{book.category_name}</Td>
                                <Td className="text-bone-soft">
                                    {book.publication_year ?? '—'}
                                </Td>
                                <Td>
                                    <StatusMarker
                                        status={book.availability_status}
                                    />
                                </Td>
                                <Td align="right" className="whitespace-nowrap">
                                    <Link
                                        href={edit(book.id)}
                                        className="text-copper-bright underline underline-offset-3"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => setArchiving(book)}
                                        className="ml-4 text-status-overdue"
                                    >
                                        Archive
                                    </button>
                                </Td>
                            </tr>
                        ))}
                    </tbody>
                </LedgerTable>

                <Pagination page={books} noun="books" />
            </PageBody>

            <ConfirmDialog
                open={archiving !== null}
                onOpenChange={(open) => !open && setArchiving(null)}
                title={`Archive ${archiving?.title}?`}
                description="It leaves the shelf and the catalog, but its borrowing history stays. You can restore it from the Archive any time."
                confirmLabel="Archive book"
                onConfirm={() =>
                    archiving &&
                    router.delete(destroy.url(archiving.id), {
                        onFinish: () => setArchiving(null),
                    })
                }
            />
        </>
    );
}

BooksIndex.layout = {
    breadcrumbs: [{ title: 'Books', href: index() }],
};
