import { CartItem, Product } from "@/types/types";
import { router, usePage } from "@inertiajs/react";
import { useEffect, useState } from "react";
import { useCart } from "@/Context/CartContext";
import { NIGERIAN_STATES } from "@/lib/nigeria";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faTrashAlt } from "@fortawesome/free-solid-svg-icons";

interface CheckoutProps {
    product: Product;
    relatedProducts: Product[];
    wishlist: Product[];
    totalPrice: number;
    CartItems: CartItem[];
}

const Checkout: React.FC<CheckoutProps> = ({
    product,
    relatedProducts,
    wishlist,
    totalPrice,
    CartItems,
}) => {
    const { props } = usePage<{
        errors?: Record<string, string>;
        auth?: { user?: Record<string, any> | null };
    }>();
    const pageErrors = props.errors ?? {};
    const user = props.auth?.user ?? null;
    const [processing, setProcessing] = useState(false);

    // Delivery details, filled from the address saved on the account.
    const [delivery, setDelivery] = useState({
        shipping_address: (user?.address as string) ?? "",
        shipping_city: (user?.city as string) ?? "",
        shipping_state: (user?.state as string) ?? "",
        shipping_phone: user?.phone_number ? String(user.phone_number) : "",
    });
    const onDeliveryChange = (
        e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>
    ) => setDelivery({ ...delivery, [e.target.name]: e.target.value });

    const {
        cartItems,
        loading,
        setCartItems,
        removeItem,
        totalPrice: contextTotalPrice,
    } = useCart();

    const [useTotalPrice, setUseTotalPrice] = useState<number>(totalPrice);

    useEffect(() => {
        if (CartItems && CartItems.length > 0) {
            setCartItems(CartItems);
            setUseTotalPrice(totalPrice);
        }
    }, [CartItems, totalPrice, setCartItems]);

    // Creates the order on the server (prices come from the database) and
    // sends the shopper to Paystack's payment page.
    const makePayment = () => {
        if (!user) {
            router.visit(route("login"));
            return;
        }
        setProcessing(true);
        router.post(
            route("checkout.start"),
            delivery,
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            }
        );
    };

    const updateQuantity = (id: number, quantity: number) => {
        router.put(
            route("cart.updateQuantity", { id }),
            { quantity: Math.max(1, quantity) },
            {
                preserveScroll: true,
                only: ["CartItems", "totalPrice"],
                onSuccess: (page) => {
                    setCartItems(page.props.CartItems as CartItem[]);
                },
            }
        );
    };

    const currencyFormat = (total: number) => {
        return new Intl.NumberFormat("en-NG", {
            style: "currency",
            currency: "NGN",
        }).format(total);
    };

    return (
        <div className="bg-gray-100 dark:bg-gray-800 dark:text-white">
            <h1 className="text-3xl font-bold mb-4">Checkout</h1>
            <div className="p-4 rounded-lg">
                <h2 className="text-2xl font-bold mb-4 bg-white dark:bg-gray-700 p-4">
                    Cart Items
                </h2>
                {cartItems.length === 0 ? (
                    <p className="text-center text-gray-500">
                        Your cart is empty.
                    </p>
                ) : (
                    <ul className="container m-auto">
                        {cartItems.map((item) => (
                            <li
                                key={item.id}
                                className="flex items-center justify-between mb-4 border-b pb-2 border-orange-400"
                            >
                                <img
                                    src={item.product.main_image}
                                    alt={item.product.name}
                                    className="w-16 h-16 object-cover mr-4 rounded-lg"
                                />
                                <div className="flex-grow">
                                    <h3 className="text-lg font-bold">
                                        {item.product.name}
                                    </h3>
                                    <p>
                                        {item.quantity} x{" "}
                                        {currencyFormat(item.product.price)}
                                    </p>
                                </div>
                                <div className="flex items-center">
                                    <span className="text-lg font-bold">
                                        {currencyFormat(
                                            item.quantity * item.product.price
                                        )}
                                    </span>
                                    <button
                                        onClick={() => removeItem(item.id)}
                                        className="ml-4 text-red-500 hover:text-red-800"
                                    >
                                        <FontAwesomeIcon icon={faTrashAlt} />
                                    </button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
                <div className="container m-auto">
                    {user && cartItems.length > 0 && (
                        <div className="mt-6 p-4 bg-white dark:bg-gray-700 rounded-lg">
                            <h3 className="text-xl font-bold mb-3">Delivery address</h3>
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <input
                                    name="shipping_address"
                                    value={delivery.shipping_address}
                                    onChange={onDeliveryChange}
                                    placeholder="Street address"
                                    className="md:col-span-2 p-2 border rounded text-black"
                                    maxLength={191}
                                    required
                                />
                                <input
                                    name="shipping_city"
                                    value={delivery.shipping_city}
                                    onChange={onDeliveryChange}
                                    placeholder="City / Town"
                                    className="p-2 border rounded text-black"
                                    maxLength={100}
                                    required
                                />
                                <select
                                    name="shipping_state"
                                    value={delivery.shipping_state}
                                    onChange={onDeliveryChange}
                                    className="p-2 border rounded text-black"
                                    required
                                >
                                    <option value="">Select state</option>
                                    {NIGERIAN_STATES.map((st) => (
                                        <option key={st} value={st}>
                                            {st}
                                        </option>
                                    ))}
                                </select>
                                <input
                                    name="shipping_phone"
                                    type="tel"
                                    value={delivery.shipping_phone}
                                    onChange={onDeliveryChange}
                                    placeholder="Phone number"
                                    className="p-2 border rounded text-black"
                                    maxLength={30}
                                    required
                                />
                            </div>
                            {pageErrors.shipping && (
                                <p className="mt-2 text-red-600">{pageErrors.shipping}</p>
                            )}
                        </div>
                    )}
                    {(pageErrors.payment || pageErrors.cart) && (
                        <p className="mt-4 p-3 rounded bg-red-100 text-red-700">
                            {pageErrors.payment || pageErrors.cart}
                        </p>
                    )}
                    <div className="flex justify-between items-center mt-4">
                        <h3 className="text-xl font-bold">Total:</h3>
                        <span className="text-xl font-bold">₦{totalPrice}</span>
                    </div>
                    <div className="w-full flex justify-around items-center">

                        <button
                            onClick={makePayment}
                            disabled={processing || cartItems.length === 0}
                            className="bg-orange-500 text-white py-3 px-8 w-full md:w-1/3 rounded-lg mt-4 hover:bg-orange-600 disabled:opacity-50"
                        >
                            {processing
                                ? "Redirecting to Paystack..."
                                : user
                                ? "Pay with Paystack"
                                : "Log in to pay"}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default Checkout;
