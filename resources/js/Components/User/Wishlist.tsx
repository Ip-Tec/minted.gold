import React, { useState } from "react";
import { Link, router, usePage } from "@inertiajs/react";

interface WishlistRow {
    id: number;
    product_id: number;
    product: {
        id: number;
        name: string;
        slug: string;
        price: number;
        main_image: string | null;
    } | null;
}

const currencyFormat = (total: number) =>
    new Intl.NumberFormat("en-NG", { style: "currency", currency: "NGN" }).format(
        Number(total) || 0
    );

function Wishlist() {
    // The dashboard page sends the wishlist with the page.
    const { props } = usePage<{ wishlists?: WishlistRow[] }>();
    const [wishlistItems, setWishlistItems] = useState<WishlistRow[]>(
        (props.wishlists ?? []).filter((item) => item.product)
    );

    const removeFromWishlist = (productId: number) => {
        router.delete(route("wishlist.destroy", productId), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setWishlistItems((prev) =>
                    prev.filter((item) => item.product_id !== productId)
                );
            },
        });
    };

    return (
        <div className="w-full max-w-6xl mx-auto p-6">
            <h2 className="text-3xl font-bold text-gray-800 dark:text-gray-200 mb-6">
                Your Wishlist
            </h2>
            {wishlistItems.length > 0 ? (
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    {wishlistItems.map((item) => (
                        <div
                            key={item.product_id}
                            className="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-4"
                        >
                            {item.product?.main_image && (
                                <img
                                    src={item.product.main_image}
                                    alt={item.product.name}
                                    className="w-full h-48 object-cover rounded-md"
                                />
                            )}
                            <h3 className="mt-4 text-lg font-semibold text-gray-800 dark:text-gray-200">
                                {item.product?.name}
                            </h3>
                            <p className="text-gray-600 dark:text-gray-400">
                                {currencyFormat(item.product?.price ?? 0)}
                            </p>
                            <div className="mt-4 flex justify-between items-center">
                                <button
                                    className="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-md"
                                    onClick={() => removeFromWishlist(item.product_id)}
                                >
                                    Remove
                                </button>
                                {item.product && (
                                    <Link
                                        href={route("show.product", item.product.slug)}
                                        className="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-md"
                                    >
                                        View product
                                    </Link>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="text-center py-12">
                    <p className="text-xl text-gray-600 dark:text-gray-400">
                        Your wishlist is empty.
                    </p>
                    <Link
                        href="/"
                        className="mt-6 inline-block bg-blue-500 hover:bg-blue-600 text-white font-semibold py-3 px-6 rounded-md"
                    >
                        Continue Shopping
                    </Link>
                </div>
            )}
        </div>
    );
}
export default Wishlist;
