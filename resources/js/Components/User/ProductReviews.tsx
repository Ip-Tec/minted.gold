import React from "react";
import { Link, useForm, usePage } from "@inertiajs/react";

export interface ProductReview {
    id: number;
    user_id: number;
    rating: number;
    comment: string;
    created_at: string;
    user?: { id: number; name: string } | null;
}

interface Props {
    productId: number;
    reviews: ProductReview[];
}

const Stars: React.FC<{ value: number }> = ({ value }) => (
    <span className="text-orange-500" aria-label={`${value} out of 5`}>
        {"★".repeat(value)}
        <span className="text-gray-300">{"★".repeat(5 - value)}</span>
    </span>
);

const ProductReviews: React.FC<Props> = ({ productId, reviews }) => {
    const { props } = usePage<{ auth?: { user?: { id: number } | null } }>();
    const user = props.auth?.user ?? null;
    const mine = user ? reviews.find((r) => r.user_id === user.id) : undefined;

    const { data, setData, post, processing, errors } = useForm({
        product_id: productId,
        rating: mine?.rating ?? 5,
        comment: mine?.comment ?? "",
    });

    const submit = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post(route("reviews.store"), { preserveScroll: true });
    };

    return (
        <section id="reviews" className="mt-10">
            <h2 className="text-2xl font-bold mb-4 dark:text-white">
                Reviews ({reviews.length})
            </h2>

            {reviews.length === 0 ? (
                <p className="text-gray-500 mb-6">No reviews yet.</p>
            ) : (
                <ul className="mb-6 space-y-4">
                    {reviews.map((review) => (
                        <li key={review.id} className="border-b pb-3 dark:border-gray-700">
                            <div className="flex items-center gap-3">
                                <Stars value={review.rating} />
                                <span className="font-semibold dark:text-white">
                                    {review.user?.name ?? "Customer"}
                                </span>
                                <span className="text-sm text-gray-500">
                                    {new Date(review.created_at).toLocaleDateString()}
                                </span>
                            </div>
                            <p className="mt-1 dark:text-gray-200">{review.comment}</p>
                        </li>
                    ))}
                </ul>
            )}

            {user ? (
                <form onSubmit={submit} className="space-y-3 max-w-xl">
                    <h3 className="text-lg font-semibold dark:text-white">
                        {mine ? "Update your review" : "Write a review"}
                    </h3>
                    <select
                        value={data.rating}
                        onChange={(e) => setData("rating", Number(e.target.value))}
                        className="p-2 border rounded"
                    >
                        {[5, 4, 3, 2, 1].map((n) => (
                            <option key={n} value={n}>
                                {n} star{n > 1 ? "s" : ""}
                            </option>
                        ))}
                    </select>
                    <textarea
                        value={data.comment}
                        onChange={(e) => setData("comment", e.target.value)}
                        rows={4}
                        className="w-full p-2 border rounded text-black"
                        placeholder="What did you think?"
                        required
                    />
                    {(errors.comment || errors.rating) && (
                        <p className="text-red-600">{errors.comment || errors.rating}</p>
                    )}
                    <button
                        type="submit"
                        disabled={processing}
                        className="bg-orange-500 text-white py-2 px-6 rounded-lg hover:bg-orange-600 disabled:opacity-50"
                    >
                        {mine ? "Update review" : "Post review"}
                    </button>
                </form>
            ) : (
                <p className="text-gray-500">
                    <Link href={route("login")} className="underline">
                        Log in
                    </Link>{" "}
                    to write a review.
                </p>
            )}
        </section>
    );
};

export default ProductReviews;
