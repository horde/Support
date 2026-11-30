<?php

/**
 * Copyright 2013-2026 Horde LLC (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (BSD). If you
 * did not receive this file, see http://www.horde.org/licenses/bsd.
 *
 * @category  Horde
 * @copyright 2013-2017 Horde LLC
 * @license   http://www.horde.org/licenses/bsd BSD
 * @package   Support
 */

/**
 * An array implemented as an object that contains case-insensitive keys.
 *
 * @author    Michael Slusarz <slusarz@horde.org>
 * @category  Horde
 * @copyright 2013-2017 Horde LLC
 * @license   http://www.horde.org/licenses/bsd BSD
 * @package   Support
 *
 * TODO: FRAMEWORK_7_0: Stop extending ArrayIterator. Implement ArrayAccess,
 * IteratorAggregate and Countable over a plain array instead
 **/
class Horde_Support_CaseInsensitiveArray extends ArrayIterator
{
    /**
     * Maps lowercased keys to their real (originally-cased) counterparts.
     * Makes case-insensitive lookups O(1) instead of a linear scan.
     *
     * @var array
     */
    protected $_caseMap = [];

    /**
     * ArrayIterator flags; tracked here because ArrayIterator::getFlags()
     * is deprecated since PHP 8.6.
     *
     * @var integer
     */
    protected $_flags = 0;

    /**
     */
    public function __construct($array = [], $flags = 0)
    {
        $this->_flags = (int)$flags;
        parent::__construct($array, $flags);

        /* @performance PHP 8.4 In testing with 5-digit arrays, array_keys wins over foreach $array as $key => $value. */
        foreach (array_keys($array) as $key) {
            $this->_caseMap[strtolower($key)] = $key;
        }
    }

    /**
     * ArrayIterator's internal storage is not exposed as a regular
     * property. PHP's default (shallow) clone does not duplicate it.
     * Rebuild storage explicitly so clones are independent.
     */
    public function __clone()
    {
        parent::__construct($this->getArrayCopy(), $this->_flags);
    }

    /**
     */
    #[ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return (is_null($offset = $this->_getRealOffset($offset)))
            ? null
            : parent::offsetGet($offset);
    }

    /**
     */
    #[ReturnTypeWillChange]
    public function offsetSet($offset, $value)
    {
        if (is_null($roffset = $this->_getRealOffset($offset))) {
            parent::offsetSet($offset, $value);
            $this->_caseMap[strtolower($offset)] = $offset;
        } else {
            parent::offsetSet($roffset, $value);
        }
    }

    /**
     */
    #[ReturnTypeWillChange]
    public function offsetExists($offset)
    {
        return !is_null($offset = $this->_getRealOffset($offset));
    }

    /**
     */
    #[ReturnTypeWillChange]
    public function offsetUnset($offset)
    {
        if (!is_null($offset = $this->_getRealOffset($offset))) {
            parent::offsetUnset($offset);
            unset($this->_caseMap[strtolower($offset)]);
        }
    }

    /**
     * Determines the actual array offset given the input offset.
     *
     * @param string $offset  Input offset.
     *
     * @return string  Real offset or null.
     */
    protected function _getRealOffset($offset)
    {
        /* Optimize: check for base $offset in array first. */
        if (parent::offsetExists($offset)) {
            return $offset;
        }

        return $this->_caseMap[strtolower($offset)] ?? null;
    }

}
