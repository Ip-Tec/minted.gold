// src/Pages/Admin/reviewsPage.tsx

import { Link, Head, useForm, router } from "@inertiajs/react";
import { PageProps } from "@/types";
import Authenticated from "@/Layouts/AuthenticatedLayout";
import AdminLayout from "@/Layouts/Admin/AdminLayout";
import { Review, Category } from "@/types/types";
import { useState } from "react";
import ReviewManagement from "@/Components/Admin/Review/ReviewManagement";

interface ReviewPageProps extends PageProps {
    // Paginated list from the server ({ data, links, ... }).
    reviews: React.ComponentProps<typeof ReviewManagement>["reviews"];
    // categories: Category[];
}

export default function ReviewPage({ auth, reviews }: ReviewPageProps) {
    const {
        post,
        delete: destroy,
        data,
        setData,
    } = useForm({
        name: "",
        image: "",
        isDeleted: false,
        createdAt: "",
        updatedAt: "",
    });

    const [_reviews, setReviews] = useState(reviews);

    console.log({ reviews });

    // ReviewForm already saved the review; just refresh the list.
    const handleAddReview = (_newReview: Review) => {
        router.reload({ only: ["reviews"] });
    };

    const handleUpdateReview = (_updatedReview: Review) => {
        router.reload({ only: ["reviews"] });
    };

    const handleDeleteReview = (reviewId: number) => {
        destroy(route("admin.review.destroy", reviewId), {
            only: ["reviews"],
            onSuccess: () => {
                // Optionally show a success message or perform other actions
            },
            onError: () => {
                // Handle errors
            },
        });
    };

    return (
        <>
            <AdminLayout auth={auth.user}>
                <Head title="Admin Review Management" />
                <ReviewManagement
                    reviews={reviews}
                    onAddReview={handleAddReview}
                    onUpdateReview={handleUpdateReview}
                    onDeleteReview={handleDeleteReview}
                />
            </AdminLayout>
        </>
    );
}
