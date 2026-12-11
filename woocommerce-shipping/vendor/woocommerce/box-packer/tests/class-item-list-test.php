<?php

namespace WooCommerce\BoxPacker\UnitTests;

use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use WooCommerce\BoxPacker\DVDoug\Item;
use WooCommerce\BoxPacker\Vendor\DVDoug\BoxPacker\ItemList;
use WooCommerce\BoxPacker\Vendor\DVDoug\BoxPacker\PackedItem;
use WooCommerce\BoxPacker\Vendor\DVDoug\BoxPacker\PackedItemList;

/**
 * The patched, run-length ItemList (patches/) must behave exactly like dvdoug 3.9.3's one-slot-per-unit list.
 *
 * The model below is the 3.9.3 list: a plain array, largest item at the end, sorted with the same comparator.
 */
class Item_List_Test extends TestCase {

	/**
	 * Model list, largest item at the end.
	 *
	 * @var Item[]
	 */
	private $model = array();

	/**
	 * Whether the model list is sorted.
	 *
	 * @var bool
	 */
	private $model_sorted = false;

	/**
	 * Distinct objects, some of which compare equal, so runs of different items can interleave.
	 *
	 * @var Item[]
	 */
	private $pool = array();

	protected function setUp(): void {
		$this->pool = array(
			'a1' => new Item( 'in', 'lbs', 2, 2, 2, 1 ),
			'a2' => new Item( 'in', 'lbs', 2, 2, 2, 1 ),
			'b1' => new Item( 'in', 'lbs', 3, 2, 1, 1 ),
			'b2' => new Item( 'in', 'lbs', 3, 2, 1, 2 ),
			'c'  => new Item( 'in', 'lbs', 4, 4, 4, 3 ),
			'd'  => new Item( 'in', 'lbs', 1, 1, 1, 0.5 ),
		);
	}

	/**
	 * @testdox Removing a run between two runs of the same item merges them and keeps the list intact.
	 */
	public function test_removing_a_middle_run_merges_its_neighbours() {
		$a = $this->pool['a1'];
		$b = $this->pool['a2'];

		$list = new ItemList();
		$list->insert( $a, 2 );
		$list->insert( $b, 1 );
		$list->insert( $a, 2 );

		$list->remove( $b );

		$this->assertSame( 4, $list->count() );
		$this->assertSame( array( $a, $a, $a, $a ), iterator_to_array( $list, false ) );
		$this->assertSame( 4, $list->extractCopiesOf( $a, 10 ), 'All four copies should come off the top as one run' );
		$this->assertSame( 0, $list->count() );
	}

	/**
	 * @testdox Random operation sequences give the same results as the 3.9.3 list.
	 */
	public function test_random_operations_match_the_unpatched_list() {
		for ( $seed = 1; $seed <= 200; $seed++ ) {
			$this->run_sequence( $seed, 80 );
		}
	}

	/**
	 * Run one seeded sequence of operations on the patched list and the model, comparing after every step.
	 *
	 * @param int $seed  Seed for the operation sequence.
	 * @param int $steps Number of operations.
	 */
	private function run_sequence( $seed, $steps ) {
		mt_srand( $seed );
		$list               = new ItemList();
		$this->model        = array();
		$this->model_sorted = false;
		$pool               = array_values( $this->pool );

		for ( $step = 1; $step <= $steps; $step++ ) {
			$context = "seed {$seed}, step {$step}";
			$item    = $pool[ mt_rand( 0, count( $pool ) - 1 ) ];
			$op      = mt_rand( 1, 100 );

			if ( $op <= 30 || 0 === $list->count() ) {
				$qty = mt_rand( 1, 5 );
				$list->insert( $item, $qty );
				$this->model_insert( $item, $qty );
				$context .= " insert {$qty}";
			} elseif ( $op <= 40 ) {
				$list->remove( $item );
				$this->model_sort();
				$this->model_remove_topmost( $item );
				$context .= ' remove';
			} elseif ( $op <= 50 ) {
				$packed = new PackedItemList();
				$count  = mt_rand( 1, 3 );
				for ( $i = 0; $i < $count; $i++ ) {
					$packed_item = $pool[ mt_rand( 0, count( $pool ) - 1 ) ];
					$packed->insert( new PackedItem( $packed_item, 0, 0, 0, $packed_item->getWidth(), $packed_item->getLength(), $packed_item->getDepth() ) );
					$this->model_remove_topmost( $packed_item );
				}
				$list->removePackedItems( $packed );
				$context .= ' removePackedItems';
			} elseif ( $op <= 60 ) {
				$this->model_sort();
				$this->assertSame( array_pop( $this->model ), $list->extract(), "{$context} extract" );
			} elseif ( $op <= 65 ) {
				$this->model_sort();
				$this->assertSame( end( $this->model ), $list->top(), "{$context} top" );
			} elseif ( $op <= 75 ) {
				$n = mt_rand( 1, $list->count() + 2 );
				$this->model_sort();
				$expected = array_reverse( array_slice( $this->model, -$n, $n ) );
				$this->assertSame( $expected, iterator_to_array( $list->topN( $n ), false ), "{$context} topN {$n}" );
			} elseif ( $op <= 85 ) {
				$max = mt_rand( 0, 6 );
				$this->model_sort();
				$taken = 0;
				while ( $taken < $max && $this->model && end( $this->model ) === $item ) {
					array_pop( $this->model );
					++$taken;
				}
				$this->assertSame( $taken, $list->extractCopiesOf( $item, $max ), "{$context} extractCopiesOf {$max}" );
			} elseif ( $op <= 90 ) {
				$this->model_sort();
				$runs = array( array( $item, mt_rand( 1, 4 ) ) );
				if ( mt_rand( 0, 1 ) ) {
					$runs[] = array( $pool[ mt_rand( 0, count( $pool ) - 1 ) ], mt_rand( 1, 4 ) );
				}
				$list = ItemList::fromRunsOnTopOf( $runs, $list );
				for ( $i = count( $runs ) - 1; $i >= 0; $i-- ) {
					for ( $q = 0; $q < $runs[ $i ][1]; $q++ ) {
						$this->model[] = $runs[ $i ][0];
					}
				}
				$context .= ' fromRunsOnTopOf';
			} elseif ( $op <= 95 ) {
				$this->model_sort();
				$volume = 0;
				foreach ( $this->model as $model_item ) {
					$volume += $model_item->getWidth() * $model_item->getLength() * $model_item->getDepth();
				}
				$this->assertSame( $volume, $list->getVolume(), "{$context} getVolume" );
			} else {
				$this->model_sort();
				$this->assertSame( array_reverse( $this->model ), iterator_to_array( $list, false ), "{$context} iteration" );
			}

			$this->assertSame( count( $this->model ), $list->count(), "{$context} count" );
		}

		$this->model_sort();
		$this->assertSame( array_reverse( $this->model ), iterator_to_array( $list, false ), "seed {$seed} final iteration" );
	}

	/**
	 * Append copies of an item, like 3.9.3's insert().
	 *
	 * @param Item $item Item.
	 * @param int  $qty  Copies.
	 */
	private function model_insert( $item, $qty ) {
		for ( $i = 0; $i < $qty; $i++ ) {
			$this->model[] = $item;
		}
		$this->model_sorted = false;
	}

	/**
	 * Sort the model with the patched list's own comparator, like 3.9.3 did before every read.
	 */
	private function model_sort() {
		if ( $this->model_sorted ) {
			return;
		}
		$compare = new ReflectionMethod( ItemList::class, 'compare' );
		$compare->setAccessible( true );
		usort(
			$this->model,
			static function ( $a, $b ) use ( $compare ) {
				return $compare->invoke( null, $a, $b );
			}
		);
		$this->model_sorted = true;
	}

	/**
	 * Remove the copy of an item nearest the top, like 3.9.3's remove() and removePackedItems().
	 *
	 * @param Item $item Item.
	 */
	private function model_remove_topmost( $item ) {
		for ( $i = count( $this->model ) - 1; $i >= 0; $i-- ) {
			if ( $this->model[ $i ] === $item ) {
				array_splice( $this->model, $i, 1 );
				return;
			}
		}
	}
}
