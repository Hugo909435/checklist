<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    lists: Array,
});

const showCreateModal = ref(false);
const form = useForm({
    name: '',
});

const createList = () => {
    form.post(route('shopping-lists.store'), {
        onSuccess: () => {
            form.reset();
            showCreateModal.value = false;
        },
    });
};

const getProgressPercentage = (list) => {
    if (list.total_items === 0) return 0;
    return Math.round((list.found_items / list.total_items) * 100);
};

const deleteList = (list) => {
    if (confirm(`Supprimer "${list.name}" de l'historique ?`)) {
        router.delete(route('shopping-lists.destroy', list.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Mes listes de courses" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Mes listes de courses
                </h2>
                <button
                    @click="showCreateModal = true"
                    class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg flex items-center gap-2"
                >
                    <span>➕</span>
                    <span>Nouvelle liste</span>
                </button>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Navigation tabs -->
                <div class="mb-6 flex gap-4 border-b">
                    <Link
                        :href="route('shopping-lists.index')"
                        class="px-4 py-2 border-b-2 border-green-500 font-medium text-green-600"
                    >
                        Mes listes
                    </Link>
                    <Link
                        :href="route('recurring-items.index')"
                        class="px-4 py-2 border-b-2 border-transparent font-medium text-gray-600 hover:text-gray-800"
                    >
                        Pré-liste
                    </Link>
                </div>

                <!-- Listes actives -->
                <div v-if="lists.filter(l => l.status === 'active').length > 0" class="mb-8">
                    <h3 class="text-lg font-semibold mb-4">📝 Listes actives</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <Link
                            v-for="list in lists.filter(l => l.status === 'active')"
                            :key="list.id"
                            :href="route('shopping-lists.show', list.id)"
                            class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition cursor-pointer"
                        >
                            <h3 class="text-xl font-bold mb-2">{{ list.name }}</h3>
                            <div class="text-gray-600 mb-3">
                                <p>{{ list.total_items }} article(s)</p>
                                <p>{{ list.found_items }} trouvé(s)</p>
                            </div>

                            <!-- Barre de progression -->
                            <div class="w-full bg-gray-200 rounded-full h-2.5">
                                <div
                                    class="bg-green-500 h-2.5 rounded-full transition-all"
                                    :style="{ width: getProgressPercentage(list) + '%' }"
                                ></div>
                            </div>
                            <p class="text-sm text-gray-500 mt-2">
                                {{ getProgressPercentage(list) }}% complété
                            </p>
                        </Link>
                    </div>
                </div>

                <!-- Historique -->
                <div v-if="lists.filter(l => l.status === 'completed').length > 0">
                    <h3 class="text-lg font-semibold mb-4">📅 Historique</h3>
                    <div class="space-y-3">
                        <div
                            v-for="list in lists.filter(l => l.status === 'completed')"
                            :key="list.id"
                            class="bg-white rounded-lg shadow p-4 hover:shadow-md transition flex justify-between items-center gap-3"
                        >
                            <Link
                                :href="route('shopping-lists.show', list.id)"
                                class="flex-1 flex justify-between items-center cursor-pointer min-w-0"
                            >
                                <div class="min-w-0">
                                    <h4 class="font-semibold truncate">{{ list.name }}</h4>
                                    <p class="text-sm text-gray-500">
                                        {{ new Date(list.completed_at).toLocaleDateString('fr-FR', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    }) }}
                                    </p>
                                </div>
                                <div class="text-right text-sm text-gray-600 flex-shrink-0 ml-4">
                                    <p>{{ list.found_items }} / {{ list.total_items }}</p>
                                </div>
                            </Link>
                            <button
                                @click="deleteList(list)"
                                class="text-red-500 hover:text-red-600 hover:bg-red-50 p-2 rounded-lg flex-shrink-0"
                                title="Supprimer"
                            >
                                🗑️
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Message si aucune liste -->
                <div v-if="lists.length === 0" class="text-center py-12">
                    <p class="text-gray-500 text-lg mb-4">Aucune liste de courses pour le moment</p>
                    <button
                        @click="showCreateModal = true"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg"
                    >
                        Créer ma première liste
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal création de liste -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
            @click.self="showCreateModal = false"
        >
            <div class="bg-white rounded-lg p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4">Nouvelle liste de courses</h3>
                <form @submit.prevent="createList">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Nom de la liste
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Ex: Courses semaine, Anniversaire..."
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            required
                        />
                        <p v-if="form.errors.name" class="text-red-500 text-sm mt-1">
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50"
                        >
                            Annuler
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg disabled:opacity-50"
                        >
                            Créer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
