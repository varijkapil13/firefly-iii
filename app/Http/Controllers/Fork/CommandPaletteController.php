<?php

/**
 * CommandPaletteController.php
 *
 * Fork-only. Backs the Cmd/Ctrl-K palette: searches accounts, categories,
 * budgets, and transaction descriptions in one pass, returning a unified
 * result list with deep-link URLs.
 */

declare(strict_types=1);

namespace FireflyIII\Http\Controllers\Fork;

use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Http\Controllers\Controller;
use FireflyIII\Repositories\Account\AccountRepositoryInterface;
use FireflyIII\Repositories\Budget\BudgetRepositoryInterface;
use FireflyIII\Repositories\Category\CategoryRepositoryInterface;
use FireflyIII\Repositories\Tag\TagRepositoryInterface;
use FireflyIII\User;
use Illuminate\Http\JsonResponse;

final class CommandPaletteController extends Controller
{
    private const int LIMIT_PER_TYPE = 5;

    private AccountRepositoryInterface  $accountRepository;
    private CategoryRepositoryInterface $categoryRepository;
    private BudgetRepositoryInterface   $budgetRepository;
    private TagRepositoryInterface      $tagRepository;

    public function __construct()
    {
        parent::__construct();
        $this->middleware(function ($request, $next) {
            /** @var User $user */
            $user                     = auth()->user();
            $this->accountRepository  = app(AccountRepositoryInterface::class);
            $this->categoryRepository = app(CategoryRepositoryInterface::class);
            $this->budgetRepository   = app(BudgetRepositoryInterface::class);
            $this->tagRepository      = app(TagRepositoryInterface::class);
            $this->accountRepository->setUser($user);
            $this->categoryRepository->setUser($user);
            $this->budgetRepository->setUser($user);
            $this->tagRepository->setUser($user);

            return $next($request);
        });
    }

    public function search(): JsonResponse
    {
        $query   = trim((string) request()->query('q', ''));
        $results = [];

        if (mb_strlen($query) < 1) {
            return response()->json(['results' => $results]);
        }

        // Accounts (assets first, then liabilities)
        $accounts = $this->accountRepository->searchAccount(
            $query,
            [AccountTypeEnum::ASSET->value, AccountTypeEnum::DEFAULT->value, AccountTypeEnum::LOAN->value, AccountTypeEnum::DEBT->value, AccountTypeEnum::MORTGAGE->value, AccountTypeEnum::EXPENSE->value, AccountTypeEnum::REVENUE->value],
            self::LIMIT_PER_TYPE,
        );
        foreach ($accounts as $account) {
            $results[] = [
                'type'  => 'account',
                'id'    => (string) $account->id,
                'label' => $account->name,
                'meta'  => 'Account',
                'icon'  => 'fa-solid fa-wallet',
                'url'   => route('accounts.show', [$account->id]),
            ];
        }

        // Categories
        $categories = $this->categoryRepository->searchCategory($query, self::LIMIT_PER_TYPE);
        foreach ($categories as $category) {
            $results[] = [
                'type'  => 'category',
                'id'    => (string) $category->id,
                'label' => $category->name,
                'meta'  => 'Category',
                'icon'  => 'fa-solid fa-tag',
                'url'   => route('categories.show', [$category->id]),
            ];
        }

        // Budgets
        $budgets = $this->budgetRepository->searchBudget($query, self::LIMIT_PER_TYPE);
        foreach ($budgets as $budget) {
            $results[] = [
                'type'  => 'budget',
                'id'    => (string) $budget->id,
                'label' => $budget->name,
                'meta'  => 'Budget',
                'icon'  => 'fa-solid fa-chart-pie',
                'url'   => route('budgets.show', [$budget->id]),
            ];
        }

        // Tags
        $tags = $this->tagRepository->searchTags($query, self::LIMIT_PER_TYPE);
        foreach ($tags as $tag) {
            $results[] = [
                'type'  => 'tag',
                'id'    => (string) $tag->id,
                'label' => $tag->tag,
                'meta'  => 'Tag',
                'icon'  => 'fa-solid fa-hashtag',
                'url'   => route('tags.show', [$tag->id]),
            ];
        }

        // Always offer a "search all transactions" escape hatch.
        $results[] = [
            'type'  => 'search',
            'id'    => 'all',
            'label' => sprintf('Search transactions for "%s"', $query),
            'meta'  => 'Full search',
            'icon'  => 'fa-solid fa-magnifying-glass',
            'url'   => route('search.index') . '?search=' . urlencode($query),
        ];

        return response()->json(['results' => $results]);
    }
}
