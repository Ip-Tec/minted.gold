import React, { useState } from "react";
import { useForm } from "@inertiajs/react";

const Newsletter: React.FC = () => {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: "",
    });
    const [done, setDone] = useState(false);

    const submit = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post(route("newsletter.subscribe"), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                setDone(true);
                reset();
            },
        });
    };

    return (
        <div className="py-12 px-6 md:px-12">
            <div className="max-w-3xl mx-auto text-center">
                <h2 className="text-3xl font-bold mb-4">
                    Subscribe to our Newsletter
                </h2>
                <p className="mb-8">
                    Stay updated with the latest news, offers, and exclusive
                    deals.
                </p>
                {done ? (
                    <p className="font-semibold">Thanks! You're subscribed.</p>
                ) : (
                    <form
                        onSubmit={submit}
                        className="flex flex-col md:flex-row justify-center items-center"
                    >
                        <input
                            type="email"
                            value={data.email}
                            onChange={(e) => setData("email", e.target.value)}
                            placeholder="Enter your email address"
                            className="w-full md:w-2/3 p-3 rounded-lg text-black focus:outline-none mb-4 md:mb-0 md:mr-4"
                            required
                        />
                        <button
                            type="submit"
                            disabled={processing}
                            className="bg-black text-white py-3 px-6 rounded-lg hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-800 disabled:opacity-50"
                        >
                            Subscribe
                        </button>
                    </form>
                )}
                {errors.email && (
                    <p className="mt-2 text-red-600">{errors.email}</p>
                )}
            </div>
        </div>
    );
};

export default Newsletter;
