import React, { useState } from "react";
import { PageProps } from "@/types";
import { Link, router, usePage } from "@inertiajs/react";

interface OrderItemRow {
    id: number;
    product_id: number;
    quantity: number;
    price: number;
    product?: {
        id: number;
        name: string;
        slug: string;
        main_image: string | null;
    } | null;
}

interface OrderRow {
    id: number;
    status: string;
    total_amount: number;
    payment_reference: string | null;
    paid_at: string | null;
    created_at: string;
    items: OrderItemRow[];
}

const ACTIVE_STATUSES = ["Pending", "Ongoing", "Delivered", "Successfully"];

const currencyFormat = (total: number) =>
    new Intl.NumberFormat("en-NG", { style: "currency", currency: "NGN" }).format(
        Number(total) || 0
    );

export default function Orders(_props: PageProps) {
    const { props } = usePage<{ orders?: OrderRow[] }>();
    const orders: OrderRow[] = props.orders ?? [];

    const activeOrders = orders.filter((o) => ACTIVE_STATUSES.includes(o.status));
    const closedOrders = orders.filter((o) => !ACTIVE_STATUSES.includes(o.status));

    const [activeTab, setActiveTab] = useState<"active" | "closed">("active");
    const shown = activeTab === "active" ? activeOrders : closedOrders;

    const cancelOrder = (id: number) => {
        if (!confirm("Cancel this order?")) return;
        router.patch(route("orders.cancel", id), {}, { preserveScroll: true });
    };

    return (
        <div className="py-12">
            <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div className="flex space-x-4 mb-6">
                    <button
                        onClick={() => setActiveTab("active")}
                        className={`py-2 px-4 rounded ${
                            activeTab === "active"
                                ? "bg-orange-500 text-white"
                                : "bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100"
                        }`}
                    >
                        Current Orders ({activeOrders.length})
                    </button>
                    <button
                        onClick={() => setActiveTab("closed")}
                        className={`py-2 px-4 rounded ${
                            activeTab === "closed"
                                ? "bg-orange-500 text-white"
                                : "bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-100"
                        }`}
                    >
                        Cancelled/Returned ({closedOrders.length})
                    </button>
                </div>

                <div className="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div className="p-6 text-gray-900 dark:text-gray-100">
                        {shown.length === 0 ? (
                            <p>No orders here yet.</p>
                        ) : (
                            shown.map((order) => (
                                <div
                                    key={order.id}
                                    className="mb-4 p-4 border-b border-gray-200 dark:border-gray-700"
                                >
                                    <div className="flex flex-wrap justify-between gap-2 mb-2">
                                        <p className="font-semibold">Order #{order.id}</p>
                                        <p>Status: {order.status}</p>
                                        <p>{new Date(order.created_at).toLocaleDateString()}</p>
                                        <p className="font-semibold">
                                            {currencyFormat(order.total_amount)}
                                        </p>
                                    </div>
                                    <ul>
                                        {order.items.map((item) => (
                                            <li key={item.id} className="flex items-center gap-4 py-2">
                                                {item.product?.main_image && (
                                                    <img
                                                        src={item.product.main_image}
                                                        alt={item.product?.name ?? "Product"}
                                                        className="w-16 h-16 object-cover rounded-lg"
                                                    />
                                                )}
                                                <div className="flex-grow">
                                                    {item.product ? (
                                                        <Link
                                                            href={route("show.product", item.product.slug)}
                                                            className="hover:underline"
                                                        >
                                                            {item.product.name}
                                                        </Link>
                                                    ) : (
                                                        <span>Product no longer available</span>
                                                    )}
                                                    <p className="text-sm text-gray-500">
                                                        {item.quantity} x {currencyFormat(item.price)}
                                                    </p>
                                                </div>
                                                {item.product && order.paid_at && (
                                                    <Link
                                                        href={`${route("show.product", item.product.slug)}#reviews`}
                                                        className="px-4 py-1 rounded-md bg-orange-600 text-slate-100 text-sm"
                                                    >
                                                        Review
                                                    </Link>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                    {order.status === "Pending" && !order.paid_at && (
                                        <button
                                            onClick={() => cancelOrder(order.id)}
                                            className="mt-2 text-sm text-red-600 hover:underline"
                                        >
                                            Cancel unpaid order
                                        </button>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
