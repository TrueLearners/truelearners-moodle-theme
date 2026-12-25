import React from 'react';
import {cn} from '@/lib/utils';
export const Button=React.forwardRef<HTMLButtonElement,React.ButtonHTMLAttributes<HTMLButtonElement>>(({className,...props},ref)=><button ref={ref} type="button" className={cn('spark-button',className)} {...props}/>);
