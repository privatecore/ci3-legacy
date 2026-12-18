<?php

/**
 * MY_Model attribute layer (application/core/MY_Model.php): prepare_attributes()
 * casts a raw DB row against the model schema. Pure data-in/data-out logic:
 * the model is built w/o the constructor and only the schema is injected.
 *
 * NOTE: Example unit tests, not a complete test suite.
 */
class MyModelAttributesTest extends PHPUnit\Framework\TestCase
{
	private function modelWithSchema(array $attributes): MY_Model
	{
		$model = (new ReflectionClass(MY_Model::class))->newInstanceWithoutConstructor();
		$prop = new ReflectionProperty(MY_Model::class, 'attributes');
		$prop->setAccessible(TRUE);
		$prop->setValue($model, $attributes);

		return $model;
	}

	private function prepare(MY_Model $model, array $row, string $event = 'get'): array
	{
		$method = new ReflectionMethod($model, 'prepare_attributes');
		$method->setAccessible(TRUE);
		return $method->invoke($model, $row, $event);
	}

	public function testHiddenAttributesAreRemovedFromOutput(): void
	{
		$model = $this->modelWithSchema([
			'id'       => ['type' => 'integer'],
			'password' => ['type' => 'string', 'hidden' => TRUE],
		]);

		$result = $this->prepare($model, ['id' => '1', 'password' => 'secret']);

		$this->assertSame(['id' => 1], $result);
	}

	public function testScalarTypesAreCasted(): void
	{
		$model = $this->modelWithSchema([
			'n' => ['type' => 'integer'],
			's' => ['type' => 'string'],
			'b' => ['type' => 'boolean'],
			'f' => ['type' => 'float'],
			'j' => ['type' => 'json'],
		]);

		$result = $this->prepare($model, ['n' => '42', 's' => 7, 'b' => '0', 'f' => '1.5', 'j' => '{"a":1}']);

		$this->assertSame(42, $result['n']);
		$this->assertSame('7', $result['s']);
		$this->assertFalse($result['b']);
		$this->assertSame(1.5, $result['f']);
		$this->assertSame(['a' => 1], $result['j']);
	}

	public function testDatetimeIsFormattedOnlyWithExplicitFormat(): void
	{
		$model = $this->modelWithSchema([
			'formatted' => ['type' => 'datetime', 'format' => 'd.m.Y H:i'],
			'raw'       => ['type' => 'datetime'],
		]);

		$result = $this->prepare($model, [
			'formatted' => '2012-02-29 10:00:00',
			'raw'       => '2012-02-29 10:00:00',
		]);

		$this->assertSame('29.02.2012 10:00', $result['formatted']);
		$this->assertSame('2012-02-29 10:00:00', $result['raw']);
	}

	public function testGenericDerivesValueFromReferencedKey(): void
	{
		// mirrors User_model::time_updated (generic, key => date_updated, strtotime)
		$model = $this->modelWithSchema([
			'date_updated' => ['type' => 'datetime'],
			'time_updated' => ['type' => 'generic', 'key' => 'date_updated', 'method' => 'strtotime'],
		]);

		$result = $this->prepare($model, ['date_updated' => '2012-02-29 10:00:00', 'time_updated' => '0']);

		$this->assertSame(1330509600, $result['time_updated']);
	}

	public function testKeysAbsentFromSchemaAreDropped(): void
	{
		$model = $this->modelWithSchema(['id' => ['type' => 'integer']]);

		$result = $this->prepare($model, ['id' => '1', 'evil_extra' => 'x']);

		$this->assertSame(['id'], array_keys($result));
	}

	public function testAttributeWithUnknownTypeIsRemoved(): void
	{
		$model = $this->modelWithSchema(['x' => ['type' => 'bogus']]);

		$result = $this->prepare($model, ['x' => 1]);

		$this->assertSame([], $result);
	}

	public function testResultKeysFollowSchemaOrder(): void
	{
		$model = $this->modelWithSchema([
			'b' => ['type' => 'string'],
			'a' => ['type' => 'string'],
		]);

		$result = $this->prepare($model, ['a' => 'first', 'b' => 'second']);

		$this->assertSame(['b', 'a'], array_keys($result));
	}
}
